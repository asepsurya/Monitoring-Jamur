/*
 * JamurSense IoT — ESP32 (Full Code)
 * - Konek ke Wi-Fi default/NVS saat awal
 * - Jika belum konek, buka AP 'JamurSense-Setup' (192.168.4.1) + DNS Captive Portal -> redirect ke /wifi
 * - Form Tailwind style: pilih Wi-Fi sekitar, isi password + toggle lihat/sembunyikan, update default NVS
 * - Jika SSID & password benar (konek sukses): tampilkan halaman "Berhasil Terhubung" (/connected) + info IP & SSID
 * - Ikon Bitmap OLED (0x3C): SDA = GPIO 22, SCK = GPIO 21
 * - DHT11 = 17, Relay 1 (Suhu) = 16, Relay 2 (RH) = 4, LED = 15 (active-low)
 * - Backend: https://demo.ruangundang.my.id (mode skip otomatis non-blokir)
 */

#include <Wire.h>
#include <Adafruit_GFX.h>
#include <Adafruit_SSD1306.h>
#include <DHT.h>
#include <WiFi.h>
#include <esp_wifi.h>
#include <WiFiClientSecure.h>
#include <HTTPClient.h>
#include <WebServer.h>
#include <DNSServer.h>
#include <Preferences.h>

// ==========================================
// 1. PENGATURAN JARINGAN, PORTAL & SERVER
// ==========================================
const char* AP_SSID_SETUP = "JamurSense-Setup";
const char* AP_PASS_SETUP = ""; // Kosongkan jika open, atau isi min. 8 karakter
const char* API_BASE      = "https://demo.ruangundang.my.id";

// Wi-Fi awal jika NVS belum pernah diisi
const char* WIFI_DEFAULT_SSID = "SURYA.NET";
const char* WIFI_DEFAULT_PASS = "asepsurya1998";

const byte DNS_PORT = 53;
const unsigned long DURASI_PORTAL_MS = 600000; // Tunggu user di portal maksimal 10 menit per sesi
const unsigned long TIMEOUT_TES_WIFI_MS = 14000;

// ==========================================
// 2. PENGATURAN PIN & HARDWARE
// ==========================================
#define DHTPIN 17
#define DHTTYPE DHT11

const int ledPin       = 15;
const int relaySuhuPin = 16;
const int relayRhPin   = 4;

#define PIN_SDA 22
#define PIN_SCK 21
#define I2C_ADDR 0x3C
#define SCREEN_WIDTH 128
#define SCREEN_HEIGHT 64
#define OLED_RESET -1

// ==========================================
// 3. PENGATURAN LOGIKA & AMBANG BATAS
// ==========================================
const bool RELAY_SUHU_ACTIVE_LOW = false;
const bool RELAY_RH_ACTIVE_LOW   = false;
const bool LED_ACTIVE_LOW        = true;

// Estimasi daya (W) tiap beban untuk perhitungan energi (kWh).
// Sesuaikan nilai ini dengan daya nyata perangkat Anda.
const float WATT_RELAY_SUHU = 300.0;
const float WATT_RELAY_RH   = 200.0;
const float WATT_LED        = 5.0;

const float BATAS_SUHU_NYALA = 50.0;
const float BATAS_SUHU_MATI  = 49.0;
const float BATAS_RH_MATI  = 50.0;
const float BATAS_RH_NYALA = 49.9;

const unsigned long JEDA_BACA_MS           = 2500;
const unsigned long JEDA_CONFIG_MS         = 15000;
const unsigned long JEDA_RECONNECT_WIFI_MS = 10000;
const unsigned long JEDA_RETRY_API_MS      = 30000;
const unsigned long TUNGGU_WIFI_BOOT_MS    = 4000;
const int HTTP_TIMEOUT_MS                  = 2500;

// ==========================================
// 4. IKON BITMAP GRAFIK (16x16 PIKSEL)
// ==========================================
const unsigned char PROGMEM iconWifi16x16[] = {
  0x00, 0x00, 0x07, 0xE0, 0x1F, 0xF8, 0x38, 0x1C,
  0x67, 0xE6, 0x4F, 0xF2, 0x1C, 0x38, 0x39, 0x9C,
  0x13, 0xC8, 0x06, 0x60, 0x04, 0x20, 0x01, 0x80,
  0x01, 0x80, 0x00, 0x00, 0x01, 0x80, 0x01, 0x80
};

const unsigned char PROGMEM iconOffline16x16[] = {
  0x00, 0x00, 0x00, 0x00, 0x18, 0x18, 0x0C, 0x30,
  0x06, 0x60, 0x03, 0xC0, 0x01, 0x80, 0x01, 0x80,
  0x03, 0xC0, 0x06, 0x60, 0x0C, 0x30, 0x18, 0x18,
  0x00, 0x00, 0x00, 0x00, 0x00, 0x00, 0x00, 0x00
};

const unsigned char PROGMEM iconSuhu16x16[] = {
  0x03, 0xC0, 0x04, 0x20, 0x04, 0x20, 0x05, 0xA0,
  0x04, 0x20, 0x05, 0xA0, 0x04, 0x20, 0x05, 0xA0,
  0x07, 0xE0, 0x0F, 0xF0, 0x1F, 0xF8, 0x1F, 0xF8,
  0x1F, 0xF8, 0x0F, 0xF0, 0x07, 0xE0, 0x00, 0x00
};

const unsigned char PROGMEM iconRh16x16[] = {
  0x01, 0x80, 0x01, 0x80, 0x03, 0xC0, 0x07, 0xE0,
  0x06, 0x60, 0x0C, 0x30, 0x18, 0x18, 0x18, 0x18,
  0x30, 0x0C, 0x30, 0x0C, 0x30, 0x0C, 0x18, 0x18,
  0x1F, 0xF8, 0x0F, 0xF0, 0x03, 0xC0, 0x00, 0x00
};

const unsigned char PROGMEM iconRelayOn16x16[] = {
  0xFF, 0xFF, 0x80, 0x01, 0x83, 0xC1, 0x87, 0xE1,
  0x8F, 0xF1, 0x8F, 0xF1, 0x8F, 0xF1, 0x8F, 0xF1,
  0x8F, 0xF1, 0x8F, 0xF1, 0x87, 0xE1, 0x83, 0xC1,
  0x80, 0x01, 0xFF, 0xFF, 0x06, 0x60, 0x06, 0x60
};

const unsigned char PROGMEM iconRelayOff16x16[] = {
  0xFF, 0xFF, 0x80, 0x01, 0x80, 0x01, 0x80, 0x01,
  0x80, 0x01, 0x80, 0x01, 0x80, 0x01, 0x80, 0x01,
  0x80, 0x01, 0x80, 0x01, 0x80, 0x01, 0x80, 0x01,
  0x80, 0x01, 0xFF, 0xFF, 0x06, 0x60, 0x06, 0x60
};

const unsigned char PROGMEM iconLedOn16x16[] = {
  0x03, 0xC0, 0x0C, 0x30, 0x13, 0xC8, 0x27, 0xE4,
  0x27, 0xE4, 0x27, 0xE4, 0x13, 0xC8, 0x0E, 0x70,
  0x07, 0xE0, 0x07, 0xE0, 0x07, 0xE0, 0x03, 0xC0,
  0x03, 0xC0, 0x01, 0x80, 0x01, 0x80, 0x00, 0x00
};

const unsigned char PROGMEM iconLedOff16x16[] = {
  0x03, 0xC0, 0x04, 0x20, 0x08, 0x10, 0x10, 0x08,
  0x10, 0x08, 0x10, 0x08, 0x08, 0x10, 0x06, 0x60,
  0x07, 0xE0, 0x04, 0x20, 0x04, 0x20, 0x03, 0xC0,
  0x03, 0xC0, 0x01, 0x80, 0x01, 0x80, 0x00, 0x00
};

// ==========================================
// 5. OBJEK & VARIABEL STATUS
// ==========================================
DHT dht(DHTPIN, DHTTYPE);
Adafruit_SSD1306 display(SCREEN_WIDTH, SCREEN_HEIGHT, &Wire, OLED_RESET);
WebServer serverWifi(80);
DNSServer dnsServer;
Preferences prefs;

String wifiDefaultSsid = "";
String wifiDefaultPass = "";
String ssidTerhubungSukses = "";
String ipTerhubungSukses = "";
int rssiTerhubungSukses = 0;

String deviceCode = "";
String deviceToken = "";
String statusApiSingkat = "SKIP";
String statusTesWifi = "Menunggu pilihan Wi-Fi";

bool nvsReady = false;
bool wifiPernahTerhubung = false;
bool oledReady = false;
bool apiSkipAktif = false;
bool portalAktif = false;
bool menungguPilihanUser = false;
bool prosesKonekBaru = false;
bool sedangTesKonekBaru = false;
bool konekBaruBerhasil = false;
int jumlahKlienApTerakhir = 0;

unsigned long waktuBacaTerakhir = 0;
unsigned long waktuReconnectTerakhir = 0;
unsigned long waktuConfigTerakhir = 0;
unsigned long waktuSkipApiMulai = 0;
unsigned long waktuMulaiPortal = 0;
unsigned long waktuMulaiKonekBaru = 0;
unsigned long waktuMulaiTesKonek = 0;
unsigned long waktuTutupPortalSetelahSukses = 0;
unsigned long waktuCekInternetTerakhir = 0;

float suhuTerakhir = NAN;
float lembapTerakhir = NAN;
bool motorSuhuJalan = false;
bool motorRhJalan = false;
bool statusLedAktif = false;

float cfgSuhuOn     = BATAS_SUHU_NYALA;
float cfgSuhuOff    = BATAS_SUHU_MATI;
float cfgRhOn       = BATAS_RH_NYALA;
float cfgRhOff      = BATAS_RH_MATI;
bool  cfgManual     = false;
bool  cfgManualSuhu = false;
bool  cfgManualRh   = false;

// Mode kontrol: AUTO / MANUAL / TEMP (Mode 1) / TEMP_TIMED (Mode 2)
String cfgMode = "AUTO";
int  cfgTempRelayOnSeconds = 300;   // durasi Relay 1 pada Mode 2 (detik)
int  cfgTempRelay2OnSeconds = 300;  // durasi Relay 2 pada Mode 2 (detik)
bool relay1TimerAktif = false;      // siklus Mode 2 sedang berjalan
int  faseRelai = 0;                 // 0=idle, 1=Relay1, 2=Relay2, 3=selesai
unsigned long waktuMulaiRelay1 = 0;

// ==========================================
// 6. NVS (UPDATE DEFAULT WI-FI) & PARSING JSON
// ==========================================
bool ensureNvs() {
  if (nvsReady) return true;
  nvsReady = prefs.begin("jamur", false);
  return nvsReady;
}

void muatWifiDefaultDariNvs() {
  if (ensureNvs()) {
    wifiDefaultSsid = prefs.getString("wifi_ssid", "");
    wifiDefaultPass = prefs.getString("wifi_pass", "");
  }
  if (wifiDefaultSsid.length() == 0) {
    wifiDefaultSsid = WIFI_DEFAULT_SSID;
    wifiDefaultPass = WIFI_DEFAULT_PASS;
  }
}

void updateWifiDefaultDiNvs(const String& ssidBaru, const String& passBaru) {
  wifiDefaultSsid = ssidBaru;
  wifiDefaultPass = passBaru;
  if (ensureNvs()) {
    prefs.putString("wifi_ssid", wifiDefaultSsid);
    prefs.putString("wifi_pass", wifiDefaultPass);
  }
  Serial.printf("[WIFI] Default di-update ke NVS -> SSID: '%s'\n", wifiDefaultSsid.c_str());
}

String ekstrakFieldJson(const String& json, const String& key) {
  String cari = "\"" + key + "\"";
  int keyIdx = json.indexOf(cari);
  if (keyIdx < 0) return "";
  int colonIdx = json.indexOf(":", keyIdx + cari.length());
  if (colonIdx < 0) return "";
  int quoteStart = json.indexOf("\"", colonIdx + 1);
  if (quoteStart < 0) return "";
  int quoteEnd = json.indexOf("\"", quoteStart + 1);
  if (quoteEnd < 0) return "";
  return json.substring(quoteStart + 1, quoteEnd);
}

float ekstrakAngkaJson(const String& json, const String& key, float fallback) {
  String cari = "\"" + key + "\"";
  int keyIdx = json.indexOf(cari);
  if (keyIdx < 0) return fallback;
  int colonIdx = json.indexOf(":", keyIdx + cari.length());
  if (colonIdx < 0) return fallback;
  int start = colonIdx + 1;
  while (start < json.length() && (json[start] == ' ' || json[start] == '\t')) start++;
  int end = start;
  while (end < json.length() &&
         (isDigit(json[end]) || json[end] == '-' || json[end] == '+' || json[end] == '.')) end++;
  if (end <= start) return fallback;
  return json.substring(start, end).toFloat();
}

bool ekstrakBoolJson(const String& json, const String& key, bool fallback) {
  String cari = "\"" + key + "\"";
  int keyIdx = json.indexOf(cari);
  if (keyIdx < 0) return fallback;
  int colonIdx = json.indexOf(":", keyIdx + cari.length());
  if (colonIdx < 0) return fallback;
  int start = colonIdx + 1;
  while (start < json.length() && (json[start] == ' ' || json[start] == '\t')) start++;
  if (json.substring(start, start + 4) == "true") return true;
  if (json.substring(start, start + 5) == "false") return false;
  return fallback;
}

String ekstrakObjekJson(const String& json, const String& key) {
  String cari = "\"" + key + "\":";
  int keyIdx = json.indexOf(cari);
  if (keyIdx < 0) return "";
  int braceStart = json.indexOf("{", keyIdx + cari.length());
  if (braceStart < 0) return "";
  int depth = 0;
  for (int i = braceStart; i < json.length(); i++) {
    char c = json[i];
    if (c == '{') depth++;
    else if (c == '}') {
      depth--;
      if (depth == 0) return json.substring(braceStart, i + 1);
    }
  }
  return "";
}

// ==========================================
// 7. PORTAL SETUP WI-FI TAILWIND STYLE & CAPTIVE REDIRECT
// ==========================================
String escapeHtml(const String& teks) {
  String out = teks;
  out.replace("&", "&amp;");
  out.replace("\"", "&quot;");
  out.replace("'", "&#39;");
  out.replace("<", "&lt;");
  out.replace(">", "&gt;");
  return out;
}

String cssTailwindStyle() {
  return
    "<style>"
    ":root{color-scheme:light}"
    "*{box-sizing:border-box}"
    "html,body{height:100%}"
    "body{margin:0;min-height:100vh;background:#f1f5f9;color:#0f172a;font-family:ui-sans-serif,system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;padding:1rem;display:flex;justify-content:center;align-items:flex-start}"
    ".wrap{width:100%;max-width:28rem;margin:0 auto}"
    ".card{background:#fff;border:1px solid #e2e8f0;border-radius:1rem;padding:1.5rem;box-shadow:0 1px 3px rgba(15,23,42,.08),0 1px 2px rgba(15,23,42,.04)}"
    ".card-head{display:flex;align-items:center;justify-content:space-between;gap:.75rem}"
    ".brand{font-size:.72rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#059669}"
    ".title{font-size:1.25rem;line-height:1.6rem;font-weight:700;color:#0f172a;margin:.35rem 0 0}"
    ".subtitle{font-size:.9rem;line-height:1.5rem;color:#64748b;margin:.5rem 0 0}"
    ".muted{color:#64748b}.small{font-size:.75rem}"
    ".strong{font-weight:600;color:#0f172a}"
    ".text-emerald{color:#047857}"
    ".mt{margin-top:1rem}"
    ".field{margin-top:1rem}"
    ".label{display:block;font-size:.78rem;font-weight:600;color:#334155;margin-bottom:.35rem}"
    ".input{width:100%;background:#fff;color:#0f172a;border:1px solid #cbd5e1;border-radius:.75rem;padding:.7rem .85rem;font-size:16px;outline:none;transition:border-color .15s,box-shadow .15s}"
    ".input:focus{border-color:#059669;box-shadow:0 0 0 3px rgba(5,150,105,.15)}"
    ".row{display:flex;gap:.5rem;align-items:center}"
    ".grow{flex:1 1 0%}"
    ".btn{border:0;font-family:inherit;font-size:.92rem;font-weight:600;border-radius:.75rem;padding:.7rem 1rem;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;transition:background .15s,color .15s}"
    ".btn-primary{background:#059669;color:#fff}.btn-primary:hover{background:#047857}"
    ".btn-secondary{background:#fff;color:#334155;border:1px solid #cbd5e1}.btn-secondary:hover{background:#f8fafc}"
    ".btn-block{width:100%;margin-top:1.25rem}"
    ".badge{display:inline-flex;align-items:center;border-radius:9999px;padding:.3rem .7rem;font-size:.72rem;font-weight:700}"
    ".badge-ok{background:#ecfdf5;color:#047857;border:1px solid #a7f3d0}"
    ".badge-wait{background:#fffbeb;color:#b45309;border:1px solid #fde68a}"
    ".status-box{margin-top:1.25rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:.85rem;padding:1rem}"
    ".status-row{display:flex;align-items:center;justify-content:space-between;gap:.75rem;font-size:.82rem}"
    ".pill-wait{background:#fffbeb;color:#b45309;border:1px solid #fde68a;border-radius:9999px;padding:.15rem .6rem;font-size:.75rem;font-weight:600}"
    ".note{margin-top:1rem;background:#fffbeb;border:1px solid #fde68a;color:#92400e;border-radius:.85rem;padding:.9rem 1rem;font-size:.85rem;line-height:1.45rem}"
    ".info-grid{margin-top:1rem;display:grid;grid-template-columns:1fr 1fr;gap:.75rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:.85rem;padding:1rem}"
    ".info-label{font-size:.72rem;color:#64748b}"
    ".info-value{margin-top:.2rem;font-weight:600;color:#0f172a;font-size:.9rem;word-break:break-all}"
    ".status-line{margin-top:1rem;font-size:.82rem;color:#64748b}"
    ".actions{margin-top:1.25rem;display:flex;gap:.5rem}"
    ".actions .btn{flex:1 1 0%}"
    ".footer{text-align:center;font-size:.75rem;color:#94a3b8;margin:.9rem 0 0}"
    ".link{color:#047857;font-size:.82rem;text-decoration:underline}"
    "</style>";
}

String buatHalamanSetupWifi() {
  int jumlahJaringan = WiFi.scanNetworks(false, true);
  String opsiWifi = "";

  for (int i = 0; i < jumlahJaringan; i++) {
    String namaWifi = WiFi.SSID(i);
    if (namaWifi.length() == 0) continue;
    int rssi = WiFi.RSSI(i);
    bool terenkripsi = (WiFi.encryptionType(i) != WIFI_AUTH_OPEN);
    String amanVal = escapeHtml(namaWifi);
    String amanLabel = escapeHtml(namaWifi);
    opsiWifi += "<option value=\"" + amanVal + "\">" + amanLabel +
                " (" + String(rssi) + " dBm • " + (terenkripsi ? "Terkunci" : "Terbuka") + ")</option>";
  }
  WiFi.scanDelete();

  String html = "<!DOCTYPE html><html lang='id'><head>";
  html += "<meta charset='UTF-8'>";
  html += "<meta name='viewport' content='width=device-width,initial-scale=1'>";
  html += "<title>JamurSense • Setup Wi-Fi</title>";
  html += cssTailwindStyle();
  html += "</head><body>";
  html += "<div class='wrap'>";
  html += "<div class='card'>";

  // Header
  html += "<div class='card-head'>";
  html += "<div>";
  html += "<div class='brand'>JamurSense IoT</div>";
  html += "<h1 class='title'>Pengaturan Wi-Fi</h1>";
  html += "</div>";
  html += "<span class='badge badge-wait'>Portal AP</span>";
  html += "</div>";

  html += "<p class='subtitle'>Pilih jaringan Wi-Fi yang tersedia dan masukkan kata sandi untuk menjadikannya default baru.</p>";

  // Form
  html += "<form action='/save' method='POST'>";

  html += "<div class='field'>";
  html += "<label class='label' for='ssid_select'>1. Pilih Wi-Fi Tersedia</label>";
  html += "<select id='ssid_select' class='input' onchange='pilihWifi(this.value)'>";
  html += "<option value=''>-- Pilih dari hasil scan --</option>" + opsiWifi + "</select>";
  html += "</div>";

  html += "<div class='field'>";
  html += "<label class='label' for='ssid'>2. Nama SSID</label>";
  html += "<input id='ssid' class='input' type='text' name='ssid' value=\"" + escapeHtml(wifiDefaultSsid) + "\" placeholder='Masukkan atau pilih nama Wi-Fi' required autocapitalize='none' autocomplete='off'>";
  html += "</div>";

  html += "<div class='field'>";
  html += "<label class='label' for='pass'>3. Kata Sandi Wi-Fi</label>";
  html += "<div class='row'>";
  html += "<input id='pass' class='input grow' type='password' name='pass' placeholder='Masukkan kata sandi jaringan'>";
  html += "<button type='button' id='btnPass' class='btn btn-secondary' onclick='togglePass()'>Lihat</button>";
  html += "</div>";
  html += "</div>";

  html += "<button type='submit' class='btn btn-primary btn-block'>Simpan &amp; Hubungkan</button>";
  html += "</form>";

  // Info & Status Realtime
  html += "<div class='status-box'>";
  html += "<div class='status-row'>";
  html += "<span class='muted'>Wi-Fi Default NVS</span>";
  html += "<span class='strong'>" + escapeHtml(wifiDefaultSsid) + "</span>";
  html += "</div>";
  html += "<div class='status-row mt'>";
  html += "<span class='muted'>Status</span>";
  html += "<span id='st' class='pill-wait'>" + escapeHtml(statusTesWifi) + "</span>";
  html += "</div>";
  html += "</div>";

  html += "</div>";
  html += "<p class='footer'>Perangkat mencoba terhubung otomatis setelah disimpan.</p>";
  html += "</div>";

  html += "<script>";
  html += "function pilihWifi(v){if(v){document.getElementById('ssid').value=v;document.getElementById('pass').focus();}}";
  html += "function togglePass(){var p=document.getElementById('pass');var b=document.getElementById('btnPass');if(p.type==='password'){p.type='text';b.textContent='Sembunyikan';}else{p.type='password';b.textContent='Lihat';}}";
  html += "setInterval(function(){";
  html += "fetch('/status').then(r=>r.json()).then(d=>{";
  html += "document.getElementById('st').innerText=d.status;";
  html += "if(d.connected){window.location.href='/connected';}";
  html += "}).catch(()=>{});";
  html += "},1500);";
  html += "</script></body></html>";
  return html;
}

String buatHalamanBerhasilTerhubung() {
  String ssidTampil = (ssidTerhubungSukses.length() > 0) ? ssidTerhubungSukses : WiFi.SSID();
  String ipTampil   = (ipTerhubungSukses.length() > 0) ? ipTerhubungSukses : WiFi.localIP().toString();
  int rssiTampil    = (WiFi.status() == WL_CONNECTED) ? WiFi.RSSI() : rssiTerhubungSukses;
  int speedTampil   = dapatkanKecepatanLinkWifi();

  String html = "<!DOCTYPE html><html lang='id'><head>";
  html += "<meta charset='UTF-8'>";
  html += "<meta name='viewport' content='width=device-width,initial-scale=1'>";
  html += "<title>JamurSense • Berhasil Terhubung</title>";
  html += cssTailwindStyle();
  html += "</head><body>";
  html += "<div class='wrap'>";
  html += "<div class='card'>";

  html += "<div class='card-head'>";
  html += "<span class='badge badge-ok'>Terhubung</span>";
  html += "<span class='muted small'>Default NVS Diperbarui</span>";
  html += "</div>";

  html += "<h1 class='title mt'>Berhasil Terhubung ke Wi-Fi</h1>";
  html += "<p class='subtitle'>SSID dan kata sandi valid. Perangkat JamurSense siap mengirim telemetri dan menjalankan kontrol.</p>";

  // Info koneksi
  html += "<div class='info-grid'>";
  html += "<div class='info-item'><div class='info-label'>SSID Aktif</div><div class='info-value text-emerald'>" + escapeHtml(ssidTampil) + "</div></div>";
  html += "<div class='info-item'><div class='info-label'>Alamat IP</div><div class='info-value'>" + escapeHtml(ipTampil) + "</div></div>";
  html += "<div class='info-item'><div class='info-label'>Sinyal (RSSI)</div><div class='info-value'>" + String(rssiTampil) + " dBm</div></div>";
  html += "<div class='info-item'><div class='info-label'>Kecepatan Link</div><div class='info-value'>" + String(speedTampil) + " Mbps</div></div>";
  html += "</div>";

  // Catatan untuk user
  html += "<div class='note'>";
  html += "Perangkat sudah terhubung. Buka aplikasi <strong>demo.ruangundang.my.id</strong> dan login, ";
  html += "lalu hubungkan perangkat dengan SSID <strong>" + escapeHtml(ssidTampil) + "</strong> dari daftar <strong>Perangkat Tersedia</strong>.";
  html += "</div>";

  html += "<div class='actions'>";
  html += "<a href='/wifi' class='btn btn-secondary'>Ganti Wi-Fi</a>";
  html += "</div>";

  html += "</div>";
  html += "<p class='footer'>Halaman ini tidak dialihkan otomatis. Silakan lanjutkan di aplikasi web.</p>";
  html += "</div>";

  html += "</body></html>";
  return html;
}

void redirectKePortalWifi() {
  if (WiFi.status() == WL_CONNECTED && konekBaruBerhasil) {
    serverWifi.sendHeader("Location", "http://192.168.4.1/connected", true);
  } else {
    serverWifi.sendHeader("Location", "http://192.168.4.1/wifi", true);
  }
  serverWifi.send(302, "text/plain", "");
}

void mulaiPortalDanTungguUser() {
  if (portalAktif) return;

  WiFi.disconnect();
  WiFi.mode(WIFI_AP_STA);
  if (strlen(AP_PASS_SETUP) >= 8) {
    WiFi.softAP(AP_SSID_SETUP, AP_PASS_SETUP);
  } else {
    WiFi.softAP(AP_SSID_SETUP);
  }

  dnsServer.start(DNS_PORT, "*", WiFi.softAPIP());

  statusTesWifi = "Menunggu HP konek & pilih Wi-Fi";
  sedangTesKonekBaru = false;
  konekBaruBerhasil = false;

  serverWifi.on("/", []() {
    redirectKePortalWifi();
  });

  serverWifi.on("/wifi", []() {
    serverWifi.send(200, "text/html", buatHalamanSetupWifi());
  });

  serverWifi.on("/connected", []() {
    serverWifi.send(200, "text/html", buatHalamanBerhasilTerhubung());
  });

  serverWifi.on("/status", []() {
    bool ok = (WiFi.status() == WL_CONNECTED);
    String json = "{\"connected\":" + String(ok ? "true" : "false") +
                  ",\"status\":\"" + escapeHtml(statusTesWifi) + "\"}";
    serverWifi.send(200, "application/json", json);
  });

  serverWifi.on("/save", HTTP_POST, []() {
    String s = serverWifi.arg("ssid");
    String p = serverWifi.arg("pass");
    s.trim();

    if (s.length() == 0) {
      serverWifi.send(400, "text/html", "<h3>SSID tidak boleh kosong</h3><a href='/wifi'>Kembali</a>");
      return;
    }

    updateWifiDefaultDiNvs(s, p);
    menungguPilihanUser = false;
    prosesKonekBaru = true;
    sedangTesKonekBaru = true;
    konekBaruBerhasil = false;
    waktuMulaiKonekBaru = millis();
    waktuMulaiTesKonek = millis();
    statusTesWifi = "Menyimpan & menghubungkan ke " + s + "...";

    String html = "<!DOCTYPE html><html lang='id'><head><meta charset='UTF-8'>";
    html += "<meta name='viewport' content='width=device-width,initial-scale=1'>";
    html += "<title>Menghubungkan...</title>" + cssTailwindStyle() + "</head><body>";
    html += "<div class='wrap'><div class='card'>";
    html += "<span class='badge badge-wait'>Proses Koneksi</span>";
    html += "<h2 class='title mt'>Menghubungkan ke " + escapeHtml(s) + "</h2>";
    html += "<p id='msg' class='subtitle'>Memeriksa SSID &amp; kata sandi...</p>";
    html += "<div class='mt'><a href='/wifi' class='link'>Kembali ke form Wi-Fi</a></div>";
    html += "</div></div>";
    html += "<script>";
    html += "setInterval(function(){";
    html += "fetch('/status').then(r=>r.json()).then(d=>{";
    html += "document.getElementById('msg').innerText=d.status;";
    html += "if(d.connected){window.location.href='/connected';}";
    html += "}).catch(()=>{});";
    html += "},1200);";
    html += "</script></body></html>";

    serverWifi.send(200, "text/html", html);
  });

  // Redirect otomatis permintaan captive portal HP
  serverWifi.on("/generate_204", []() { redirectKePortalWifi(); });
  serverWifi.on("/gen_204", []() { redirectKePortalWifi(); });
  serverWifi.on("/hotspot-detect.html", []() { redirectKePortalWifi(); });
  serverWifi.on("/fwlink", []() { redirectKePortalWifi(); });
  serverWifi.onNotFound([]() { redirectKePortalWifi(); });

  serverWifi.begin();
  portalAktif = true;
  menungguPilihanUser = true;
  prosesKonekBaru = false;
  jumlahKlienApTerakhir = 0;
  waktuMulaiPortal = millis();

  Serial.printf("[PORTAL] Menunggu HP konek ke '%s' & pilih Wi-Fi di http://%s/wifi\n",
                AP_SSID_SETUP,
                WiFi.softAPIP().toString().c_str());
}

void hentikanPortalWifi() {
  if (!portalAktif) return;
  dnsServer.stop();
  serverWifi.stop();
  WiFi.softAPdisconnect(true);
  WiFi.mode(WIFI_STA);
  portalAktif = false;
  menungguPilihanUser = false;
  prosesKonekBaru = false;
  sedangTesKonekBaru = false;
  konekBaruBerhasil = false;
  Serial.println("[PORTAL] Ditutup.");
}

void tanganiPortalWifi() {
  if (!portalAktif) return;
  dnsServer.processNextRequest();
  serverWifi.handleClient();

  int klienSekarang = WiFi.softAPgetStationNum();
  if (klienSekarang != jumlahKlienApTerakhir) {
    jumlahKlienApTerakhir = klienSekarang;
    if (klienSekarang > 0 && !sedangTesKonekBaru && !konekBaruBerhasil) {
      statusTesWifi = "HP terhubung (" + String(klienSekarang) + "). Pilih Wi-Fi & isi password";
      Serial.printf("[PORTAL] %d perangkat HP terhubung ke '%s'. Silakan pilih Wi-Fi & masukkan password.\n",
                    klienSekarang, AP_SSID_SETUP);
    }
  }

  if (prosesKonekBaru && millis() - waktuMulaiKonekBaru >= 350) {
    prosesKonekBaru = false;
    WiFi.begin(wifiDefaultSsid.c_str(), wifiDefaultPass.c_str());
    waktuReconnectTerakhir = millis();
    Serial.printf("[WIFI] Mencoba terhubung ke default baru '%s'...\n", wifiDefaultSsid.c_str());
  }

  if (WiFi.status() == WL_CONNECTED) {
    ssidTerhubungSukses = WiFi.SSID();
    ipTerhubungSukses = WiFi.localIP().toString();
    rssiTerhubungSukses = WiFi.RSSI();
    statusTesWifi = "Berhasil terhubung ke " + ssidTerhubungSukses + " (" + ipTerhubungSukses + ")";

    if (!konekBaruBerhasil) {
      konekBaruBerhasil = true;
      sedangTesKonekBaru = false;
      waktuTutupPortalSetelahSukses = millis();
      Serial.printf("[WIFI] Berhasil terhubung! SSID: %s | IP: %s\n",
                    ssidTerhubungSukses.c_str(),
                    ipTerhubungSukses.c_str());
      Serial.println("[WIFI] Halaman /connected aktif 30 detik, lalu AP ditutup.");
    }

    // Beri jeda 30 detik agar browser HP sempat menampilkan halaman Berhasil Terhubung
    if (millis() - waktuTutupPortalSetelahSukses >= 30000) {
      hentikanPortalWifi();
    }
  } else if (sedangTesKonekBaru && millis() - waktuMulaiTesKonek >= TIMEOUT_TES_WIFI_MS) {
    sedangTesKonekBaru = false;
    statusTesWifi = "Gagal konek ke " + wifiDefaultSsid + ". Periksa password atau pilih Wi-Fi lain";
  } else if (!menungguPilihanUser && !prosesKonekBaru && !konekBaruBerhasil &&
             millis() - waktuMulaiPortal >= DURASI_PORTAL_MS) {
    hentikanPortalWifi();
  }
}

// ==========================================
// 8. KONEKSI WI-FI & API (NON-BLOKIR + SKIP)
// ==========================================
void tandaiApiGagal(const String& kodeSingkat) {
  statusApiSingkat = kodeSingkat;
  apiSkipAktif = true;
  waktuSkipApiMulai = millis();
}

void resetSkipApi() {
  apiSkipAktif = false;
}

bool bolehAksesApi() {
  if (WiFi.status() != WL_CONNECTED) {
    statusApiSingkat = "SKIP-WF";
    return false;
  }
  if (apiSkipAktif) {
    if (millis() - waktuSkipApiMulai < JEDA_RETRY_API_MS) {
      statusApiSingkat = "SKIP-API";
      return false;
    }
    apiSkipAktif = false;
  }
  return true;
}

// Estimasi kecepatan link Wi-Fi (Mbps) berdasarkan mode PHY yang dinegosiasikan.
int dapatkanKecepatanLinkWifi() {
  wifi_ap_record_t info;
  if (esp_wifi_sta_get_ap_info(&info) != ESP_OK) return 0;
  if (info.phy_11ax) return 143;   // 802.11ax MCS7 20MHz 0.4us
  if (info.phy_11n)  return 72;    // 802.11n MCS7 20MHz 0.4us
  if (info.phy_11g)  return 54;    // 802.11g
  if (info.phy_11b)  return 11;    // 802.11b
  return 1;
}

// Escape karakter khusus agar SSID aman disisipkan ke JSON.
String escapeJson(const String& teks) {
  String out = teks;
  out.replace("\\", "\\\\");
  out.replace("\"", "\\\"");
  return out;
}

void cetakInfoJaringan(const char* label) {
  Serial.printf("[WIFI][%s] SSID: %s | IP: %s | MAC: %s | RSSI: %d dBm\n",
                label,
                WiFi.SSID().c_str(),
                WiFi.localIP().toString().c_str(),
                WiFi.macAddress().c_str(),
                WiFi.RSSI());
}

void cekWiFiNonBlokir() {
  if (WiFi.status() == WL_CONNECTED) {
    if (!wifiPernahTerhubung) {
      wifiPernahTerhubung = true;
      resetSkipApi();
      cetakInfoJaringan("CONNECTED");
    }
    return;
  }

  if (wifiPernahTerhubung) {
    wifiPernahTerhubung = false;
    statusApiSingkat = "SKIP-WF";
    Serial.println("[WIFI] Terputus, lanjut mode lokal (skip jaringan).");
  }

  if (portalAktif) {
    if (!menungguPilihanUser && !prosesKonekBaru && !sedangTesKonekBaru) {
      unsigned long sekarang = millis();
      if (sekarang - waktuReconnectTerakhir >= JEDA_RECONNECT_WIFI_MS && wifiDefaultSsid.length() > 0) {
        waktuReconnectTerakhir = sekarang;
        WiFi.begin(wifiDefaultSsid.c_str(), wifiDefaultPass.c_str());
      }
    }
    return;
  }

  if (millis() >= TUNGGU_WIFI_BOOT_MS) {
    mulaiPortalDanTungguUser();
  }
}

bool ensureRegistered() {
  if (deviceToken != "" && deviceCode != "") return true;

  if (ensureNvs()) {
    deviceToken = prefs.getString("token", "");
    deviceCode  = prefs.getString("code", "");
    if (deviceToken != "" && deviceCode != "") {
      statusApiSingkat = "NVS-OK";
      return true;
    }
  }

  if (!bolehAksesApi()) return false;

  String mac = WiFi.macAddress();
  String fallbackCode = "ESP-" + mac;
  String url = String(API_BASE) + "/api/v1/devices/register";

  WiFiClientSecure client;
  client.setInsecure();
  client.setTimeout(HTTP_TIMEOUT_MS / 1000);

  HTTPClient http;
  http.setTimeout(HTTP_TIMEOUT_MS);
  if (!http.begin(client, url)) {
    tandaiApiGagal("SKIP-API");
    return false;
  }
  http.addHeader("Content-Type", "application/json");

  String body = "{\"mac\":\"" + mac + "\",\"name\":\"Kumbung " + mac.substring(0, 8) + "\"}";
  int code = http.POST(body);
  String resp = (code > 0) ? http.getString() : "";
  http.end();

  if (code == 201 || code == 200) {
    String parsedCode  = ekstrakFieldJson(resp, "code");
    String parsedToken = ekstrakFieldJson(resp, "api_token");
    if (parsedCode == "") parsedCode = fallbackCode;

    if (parsedToken != "") {
      deviceCode  = parsedCode;
      deviceToken = parsedToken;
      statusApiSingkat = "REG-OK";
      resetSkipApi();

      if (ensureNvs()) {
        prefs.putString("code", deviceCode);
        prefs.putString("token", deviceToken);
      }
      return true;
    }
  }

  tandaiApiGagal("SKIP-API");
  return false;
}

// Hapus kredensial perangkat (code/token) dari NVS agar registrasi ulang.
// Dipakai saat server menolak token (mis. perangkat sudah dihapus di web).
void hapusKredensialPerangkat() {
  deviceCode = "";
  deviceToken = "";
  if (ensureNvs()) {
    prefs.remove("code");
    prefs.remove("token");
  }
  resetSkipApi();
  Serial.println("[API] Token ditolak server. Kredensial dihapus, akan registrasi ulang.");
}

void terapkanKonfigurasi(const String& json) {
  String mode = ekstrakFieldJson(json, "control_mode");
  cfgMode = mode;
  if (mode == "MANUAL") cfgManual = true;
  else cfgManual = false;

  int durasiRelay1 = (int) ekstrakAngkaJson(json, "temp_relay_on_seconds", cfgTempRelayOnSeconds);
  if (durasiRelay1 >= 10) cfgTempRelayOnSeconds = durasiRelay1;
  int durasiRelay2 = (int) ekstrakAngkaJson(json, "temp_relay2_on_seconds", cfgTempRelay2OnSeconds);
  if (durasiRelay2 >= 10) cfgTempRelay2OnSeconds = durasiRelay2;

  float tOn  = ekstrakAngkaJson(json, "temp_on",  cfgSuhuOn);
  float tOff = ekstrakAngkaJson(json, "temp_off", cfgSuhuOff);
  float rOn  = ekstrakAngkaJson(json, "rh_on",    cfgRhOn);
  float rOff = ekstrakAngkaJson(json, "rh_off",   cfgRhOff);

  if (tOn > 0.0 && tOff > 0.0 && tOff <= tOn) {
    cfgSuhuOn = tOn;
    cfgSuhuOff = tOff;
  }
  if (rOn >= 0.0 && rOff >= 0.0 && rOff >= rOn) {
    cfgRhOn = rOn;
    cfgRhOff = rOff;
  }

  bool manualEnabled = ekstrakBoolJson(json, "enabled", cfgManual);
  cfgManualSuhu = ekstrakBoolJson(json, "relay_temp_on", cfgManualSuhu);
  cfgManualRh   = ekstrakBoolJson(json, "relay_rh_on",   cfgManualRh);
  if (manualEnabled) cfgManual = true;
}

void ambilKonfigurasi() {
  if (!bolehAksesApi()) return;
  if (!ensureRegistered()) return;

  String url = String(API_BASE) + "/api/v1/devices/" + deviceCode + "/config";

  WiFiClientSecure client;
  client.setInsecure();
  client.setTimeout(HTTP_TIMEOUT_MS / 1000);

  HTTPClient http;
  http.setTimeout(HTTP_TIMEOUT_MS);
  if (!http.begin(client, url)) {
    tandaiApiGagal("SKIP-API");
    return;
  }
  http.addHeader("Authorization", "Bearer " + deviceToken);

  int code = http.GET();
  if (code == 200) {
    String resp = http.getString();
    terapkanKonfigurasi(resp);
    resetSkipApi();
  } else if (code == 401 || code == 403) {
    hapusKredensialPerangkat();
  } else {
    tandaiApiGagal("SKIP-API");
  }
  http.end();
}

// Estimasi daya total (W) dari status actuator.
float dapatkanDayaWatt(bool relayTemp, bool relayRh, bool ledOn) {
  float w = 0.0;
  if (relayTemp) w += WATT_RELAY_SUHU;
  if (relayRh)   w += WATT_RELAY_RH;
  if (ledOn)     w += WATT_LED;
  return w;
}

void kirimTelemetri(float t, float h, bool relayTemp, bool relayRh, bool ledOn) {
  if (!bolehAksesApi()) return;
  if (!ensureRegistered()) return;

  String url = String(API_BASE) + "/api/v1/telemetry";
  WiFiClientSecure client;
  client.setInsecure();
  client.setTimeout(HTTP_TIMEOUT_MS / 1000);

  HTTPClient http;
  http.setTimeout(HTTP_TIMEOUT_MS);
  if (!http.begin(client, url)) {
    tandaiApiGagal("SKIP-API");
    return;
  }
  http.addHeader("Content-Type", "application/json");
  http.addHeader("Authorization", "Bearer " + deviceToken);

  String payload = "{";
  payload += "\"device_code\":\"" + deviceCode + "\",";
  payload += "\"temperature\":" + String(t, 1) + ",";
  payload += "\"humidity\":" + String(h, 1) + ",";
  payload += "\"relay_temp_on\":" + String(relayTemp ? "true" : "false") + ",";
  payload += "\"relay_rh_on\":" + String(relayRh ? "true" : "false") + ",";
  payload += "\"led_on\":" + String(ledOn ? "true" : "false") + ",";
  payload += "\"rssi\":" + String(WiFi.RSSI()) + ",";
  payload += "\"wifi_ssid\":\"" + escapeJson(WiFi.SSID()) + "\",";
  payload += "\"wifi_speed\":" + String(dapatkanKecepatanLinkWifi()) + ",";
  payload += "\"power_watt\":" + String(dapatkanDayaWatt(relayTemp, relayRh, ledOn), 1) + ",";
  payload += "\"uptime\":" + String(millis() / 1000);
  payload += "}";

  int code = http.POST(payload);
  String resp = (code > 0) ? http.getString() : "";
  http.end();

  if (code == 201 || code == 200) {
    statusApiSingkat = "TX-OK";
    resetSkipApi();
    String cfgObj = ekstrakObjekJson(resp, "config");
    if (cfgObj != "") terapkanKonfigurasi(cfgObj);
  } else if (code == 401 || code == 403) {
    hapusKredensialPerangkat();
  } else {
    tandaiApiGagal("SKIP-API");
  }
}

// ==========================================
// 9. RELAY & LED
// ==========================================
void tulisPinAktuator(int pin, bool aktif, bool activeLow) {
  digitalWrite(pin, activeLow ? (aktif ? LOW : HIGH) : (aktif ? HIGH : LOW));
}

void setMotorSuhu(bool nyalakan) {
  motorSuhuJalan = nyalakan;
  tulisPinAktuator(relaySuhuPin, motorSuhuJalan, RELAY_SUHU_ACTIVE_LOW);
}

void setMotorRh(bool nyalakan) {
  motorRhJalan = nyalakan;
  tulisPinAktuator(relayRhPin, motorRhJalan, RELAY_RH_ACTIVE_LOW);
}

void updateLedIndikator() {
  statusLedAktif = motorSuhuJalan || motorRhJalan;
  tulisPinAktuator(ledPin, statusLedAktif, LED_ACTIVE_LOW);
}

void terapkanKontrol() {
  if (cfgManual) {
    setMotorSuhu(cfgManualSuhu);
    setMotorRh(cfgManualRh);
    updateLedIndikator();
    return;
  }

  // Mode 1: suhu saja -> hanya Relay 1 yang dikendalikan suhu.
  if (cfgMode == "TEMP") {
    if (suhuTerakhir >= cfgSuhuOn) setMotorSuhu(true);
    else if (suhuTerakhir <= cfgSuhuOff) setMotorSuhu(false);
    setMotorRh(false);
    updateLedIndikator();
    return;
  }

  // Mode 2: suhu + timer -> Relay 1 selama durasi 1, lalu Relay 2 selama durasi 2, lalu keduanya OFF.
  if (cfgMode == "TEMP_TIMED") {
    if (suhuTerakhir >= cfgSuhuOn) {
      if (!relay1TimerAktif) {
        relay1TimerAktif = true;
        faseRelai = 1;
        waktuMulaiRelay1 = millis();
      }
      if (faseRelai == 1) {
        setMotorSuhu(true);
        setMotorRh(false);
        if (millis() - waktuMulaiRelay1 >= (unsigned long) cfgTempRelayOnSeconds * 1000UL) {
          faseRelai = 2;
          waktuMulaiRelay1 = millis();
        }
      } else if (faseRelai == 2) {
        setMotorSuhu(false);
        setMotorRh(true);
        if (millis() - waktuMulaiRelay1 >= (unsigned long) cfgTempRelay2OnSeconds * 1000UL) {
          faseRelai = 3;
        }
      } else {
        // fase 3: siklus selesai, semua OFF sampai suhu turun.
        setMotorSuhu(false);
        setMotorRh(false);
      }
    } else if (suhuTerakhir <= cfgSuhuOff) {
      relay1TimerAktif = false;
      faseRelai = 0;
      setMotorSuhu(false);
      setMotorRh(false);
    }
    updateLedIndikator();
    return;
  }

  // Mode AUTO (default): suhu + kelembapan.
  if (suhuTerakhir >= cfgSuhuOn) setMotorSuhu(true);
  else if (suhuTerakhir <= cfgSuhuOff) setMotorSuhu(false);

  if (lembapTerakhir >= cfgRhOff) setMotorRh(false);
  else if (lembapTerakhir <= cfgRhOn) setMotorRh(true);

  updateLedIndikator();
}

// ==========================================
// 10. TAMPILAN OLED + IKON BITMAP (SDA=22, SCK=21, 0x3C)
// ==========================================
void tampilkanOled() {
  if (!oledReady) return;

  bool wifiOk = (WiFi.status() == WL_CONNECTED);

  display.clearDisplay();
  display.setTextSize(1);
  display.setTextColor(SSD1306_WHITE);

  // Header + Ikon WiFi/Offline
  display.drawBitmap(0, 0, wifiOk ? iconWifi16x16 : iconOffline16x16, 16, 16, SSD1306_WHITE);
  display.setCursor(20, 4);
  if (wifiOk) {
    display.print("JamurSense");
  } else if (portalAktif) {
    display.print(jumlahKlienApTerakhir > 0 ? "HP Konek" : "Tunggu HP");
  } else {
    display.print("ModeLokal");
  }
  display.setCursor(116, 4);
  display.print(cfgManual ? "M" : "A");

  display.drawLine(0, 17, 127, 17, SSD1306_WHITE);

  // Baris Suhu + Ikon Termometer
  display.drawBitmap(0, 20, iconSuhu16x16, 16, 16, SSD1306_WHITE);
  display.setCursor(20, 24);
  if (isnan(suhuTerakhir)) display.print("T:--.-C");
  else display.printf("T:%.1fC", suhuTerakhir);

  // Baris Kelembapan + Ikon Tetesan Air
  display.drawBitmap(72, 20, iconRh16x16, 16, 16, SSD1306_WHITE);
  display.setCursor(90, 24);
  if (isnan(lembapTerakhir)) display.print("--.-%");
  else display.printf("%.0f%%", lembapTerakhir);

  display.drawLine(0, 38, 127, 38, SSD1306_WHITE);

  // Baris Aktuator: Ikon Relay 1, Relay 2, dan LED
  display.drawBitmap(0, 42, motorSuhuJalan ? iconRelayOn16x16 : iconRelayOff16x16, 16, 16, SSD1306_WHITE);
  display.setCursor(18, 46);
  display.print("R1");

  display.drawBitmap(42, 42, motorRhJalan ? iconRelayOn16x16 : iconRelayOff16x16, 16, 16, SSD1306_WHITE);
  display.setCursor(60, 46);
  display.print("R2");

  display.drawBitmap(84, 42, statusLedAktif ? iconLedOn16x16 : iconLedOff16x16, 16, 16, SSD1306_WHITE);
  display.setCursor(102, 46);
  display.print(statusApiSingkat.substring(0, 3));

  display.display();
}

void setup() {
  Serial.begin(115200);
  delay(300);
  Serial.println("\n=== JamurSense IoT Booting ===");

  Wire.begin(PIN_SDA, PIN_SCK);

  pinMode(relaySuhuPin, OUTPUT);
  pinMode(relayRhPin, OUTPUT);
  pinMode(ledPin, OUTPUT);

  setMotorSuhu(false);
  setMotorRh(false);
  updateLedIndikator();

  oledReady = display.begin(SSD1306_SWITCHCAPVCC, I2C_ADDR);
  if (oledReady) {
    display.clearDisplay();
    display.setTextSize(1);
    display.setTextColor(SSD1306_WHITE);
    display.drawBitmap(56, 6, iconWifi16x16, 16, 16, SSD1306_WHITE);
    display.setCursor(22, 28);
    display.println("Selamat Datang");
    display.setCursor(18, 42);
    display.println("JamurSense IoT...");
    display.display();
  }

  dht.begin();
  delay(1500);

  muatWifiDefaultDariNvs();
  WiFi.mode(WIFI_STA);
  WiFi.setAutoReconnect(true);
  WiFi.begin(wifiDefaultSsid.c_str(), wifiDefaultPass.c_str());
  waktuReconnectTerakhir = millis();

  unsigned long mulaiWifi = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - mulaiWifi < TUNGGU_WIFI_BOOT_MS) {
    delay(250);
  }

  if (WiFi.status() == WL_CONNECTED) {
    wifiPernahTerhubung = true;
    cetakInfoJaringan("BOOT-OK");
    if (ensureRegistered()) {
      ambilKonfigurasi();
      waktuConfigTerakhir = millis();
      terapkanKontrol();
    }
  } else {
    statusApiSingkat = "SKIP-WF";
    mulaiPortalDanTungguUser();
  }

  tampilkanOled();
}

void loop() {
  tanganiPortalWifi();
  cekWiFiNonBlokir();

  // Saat portal Wi-Fi aktif, JANGAN jalankan panggilan API (HTTPS blocking)
  // agar halaman /status & /connected tetap responsif di HP.
  if (!portalAktif && millis() - waktuConfigTerakhir >= JEDA_CONFIG_MS) {
    waktuConfigTerakhir = millis();
    ambilKonfigurasi();
  }

  if (millis() - waktuBacaTerakhir < JEDA_BACA_MS) {
    return;
  }
  waktuBacaTerakhir = millis();

  float kelembapan = dht.readHumidity();
  float suhu = dht.readTemperature();

  if (isnan(kelembapan) || isnan(suhu)) {
    delay(200);
    kelembapan = dht.readHumidity();
    suhu = dht.readTemperature();
  }

  if (isnan(kelembapan) || isnan(suhu)) {
    Serial.println("Gagal membaca data dari sensor DHT11!");
  } else {
    suhuTerakhir = suhu;
    lembapTerakhir = kelembapan;

    terapkanKontrol();
    if (!portalAktif) {
      kirimTelemetri(suhuTerakhir, lembapTerakhir, motorSuhuJalan, motorRhJalan, statusLedAktif);
    }

    Serial.printf("RH: %.1f %% | T: %.1f C | R1(16): %s | R2(4): %s | LED(15): %s | API: %s\n",
                  lembapTerakhir,
                  suhuTerakhir,
                  motorSuhuJalan ? "ON" : "OFF",
                  motorRhJalan ? "ON" : "OFF",
                  statusLedAktif ? "ON" : "OFF",
                  statusApiSingkat.c_str());
  }

  if (cfgManual) {
    terapkanKontrol();
  }

  tampilkanOled();
}