/*
 * JamurSense IoT — ESP32 (OLED + auto-register + auto-telemetry + auto-config)
 * Domain backend: https://demo.ruangundang.my.id
 * ------------------------------------------------------------------
 * - device_code otomatis dari MAC (ESP-<MAC>)
 * - token otomatis dari server saat boot pertama, disimpan di NVS
 * - kirim telemetri tiap 2.5s ke POST /api/v1/telemetry
 * - ambil konfigurasi (ambang batas + override manual) otomatis dari server
 *   (GET /api/v1/devices/{code}/config) tiap beberapa detik & saat boot
 * - kontrol lokal (histeresis) memakai ambang dari server; mode MANUAL
 *   mengikuti perintah relay dari aplikasi
 * - tampilan OLED dengan ikon bitmap
 *
 * Library: WiFi, WiFiClientSecure, HTTPClient, Preferences (built-in),
 *          DHT, Adafruit_GFX, Adafruit_SH110X.
 */

#include <Wire.h>
#include <Adafruit_GFX.h>
#include <Adafruit_SH110X.h>
#include <DHT.h>
#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <HTTPClient.h>
#include <Preferences.h>

// ==========================================
// 1. PENGATURAN JARINGAN & SERVER
// ==========================================
const char* WIFI_SSID = "CirkitWifi";
const char* WIFI_PASS = "";
const char* API_BASE  = "https://demo.ruangundang.my.id";

// ==========================================
// 2. PENGATURAN PIN & HARDWARE
// ==========================================
#define DHTPIN 4            // Pin data sensor suhu & kelembapan DHT22
#define DHTTYPE DHT22       // Tipe sensor DHT22
#define RELAY_SUHU_PIN 27   // Relay 1: kontrol motor suhu
#define RELAY_RH_PIN 14     // Relay 2: kontrol motor kelembapan (RH)
#define LED_PIN 18          // Pin indikator LED
#define I2C_ADDR 0x3C       // Alamat I2C layar OLED SH1106
#define SCREEN_WIDTH 128
#define SCREEN_HEIGHT 64
#define OLED_RESET -1

// ==========================================
// 3. PENGATURAN LOGIKA & AMBANG BATAS (default awal)
// ==========================================
const bool RELAY_SUHU_ACTIVE_LOW = false;
const bool RELAY_RH_ACTIVE_LOW   = false;
const bool LED_ACTIVE_LOW        = true;

const float BATAS_SUHU_NYALA = 50.0;
const float BATAS_SUHU_MATI  = 49.0;
const float BATAS_RH_MATI  = 50.0;
const float BATAS_RH_NYALA = 49.9;

const unsigned long JEDA_BACA_MS = 2000;   // DHT22 minimal 2000ms antar baca
const unsigned long JEDA_CONFIG_MS = 15000;
const unsigned long JEDA_RECONNECT_WIFI_MS = 5000;
const int HTTP_TIMEOUT_MS = 3000;

// Estimasi daya tiap aktuator (Watt) — sesuaikan dengan beban nyata.
const float DAYA_RELAY_SUHU = 60.0;
const float DAYA_RELAY_RH   = 45.0;
const float DAYA_LED        = 5.0;

// ==========================================
// 4. IKON BITMAP OLED (12x10 & 10x14)
// ==========================================
static const unsigned char PROGMEM icon_wifi_on[] = {
  0x00, 0x00, 0x1F, 0x80, 0x60, 0x60, 0x8F, 0x10, 0x31, 0xC0,
  0x4A, 0x20, 0x1F, 0x80, 0x04, 0x00, 0x0E, 0x00, 0x04, 0x00
};

static const unsigned char PROGMEM icon_wifi_off[] = {
  0x00, 0x00, 0x1F, 0x80, 0x60, 0x60, 0x88, 0x10, 0x24, 0x40,
  0x42, 0x20, 0x11, 0x80, 0x04, 0x00, 0x0E, 0x00, 0x04, 0x00
};

static const unsigned char PROGMEM icon_cloud_ok[] = {
  0x00, 0x00, 0x0E, 0x00, 0x1F, 0x80, 0x7F, 0xE0, 0xFF, 0xF0,
  0xFF, 0xF0, 0x7F, 0xE0, 0x00, 0x00, 0x00, 0x00, 0x00, 0x00
};

static const unsigned char PROGMEM icon_temp[] = {
  0x18, 0x00, 0x24, 0x00, 0x24, 0x00, 0x24, 0x00, 0x24, 0x00,
  0x24, 0x00, 0x24, 0x00, 0x3C, 0x00, 0x7E, 0x00, 0xFF, 0x00,
  0xFF, 0x00, 0x7E, 0x00, 0x3C, 0x00, 0x00, 0x00
};

static const unsigned char PROGMEM icon_rh[] = {
  0x10, 0x00, 0x10, 0x00, 0x38, 0x00, 0x38, 0x00, 0x7C, 0x00,
  0x7C, 0x00, 0xFE, 0x00, 0xFF, 0x00, 0xFF, 0x00, 0xFF, 0x00,
  0x7E, 0x00, 0x3C, 0x00, 0x00, 0x00, 0x00, 0x00
};

// ==========================================
// 5. OBJEK & VARIABEL STATUS
// ==========================================
DHT dht(DHTPIN, DHTTYPE);
Adafruit_SH1106G display(SCREEN_WIDTH, SCREEN_HEIGHT, &Wire, OLED_RESET);
Preferences prefs;

String deviceCode = "";
String deviceToken = "";
String statusApiSingkat = "INIT";
bool nvsReady = false;
bool wifiPernahTerhubung = false;

unsigned long waktuBacaTerakhir = 0;
unsigned long waktuReconnectTerakhir = 0;
unsigned long waktuConfigTerakhir = 0;

float suhuTerakhir = NAN;
float lembapTerakhir = NAN;
bool motorSuhuJalan = false;
bool motorRhJalan = false;

// --- Konfigurasi dari server (ambang + override manual) ---
float cfgSuhuOn  = BATAS_SUHU_NYALA;
float cfgSuhuOff = BATAS_SUHU_MATI;
float cfgRhOn    = BATAS_RH_NYALA;
float cfgRhOff   = BATAS_RH_MATI;
bool  cfgManual  = false;   // true bila control_mode == MANUAL
bool  cfgManualSuhu = false;
bool  cfgManualRh   = false;

// ==========================================
// 6. FUNGSI JARINGAN & LOG SERIAL
// ==========================================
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

// Ambil nilai angka (mis. 50.0) untuk key tertentu.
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

// Ambil nilai boolean (true/false) untuk key tertentu.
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

// Ambil substring objek (mis. "config":{...}) dengan menyeimbangkan kurung.
String ekstrakObjekJson(const String& json, const String& key) {
  String cari = "\"" + key + "\":";
  int keyIdx = json.indexOf(cari);
  if (keyIdx < 0) return "";

  int braceStart = json.indexOf("{", keyIdx + cari.length());
  if (braceStart < 0) return "";

  int depth = 0;
  for (int i = braceStart; i < json.length(); i++) {
    char c = json[i];
    if (c == '{') {
      depth++;
    } else if (c == '}') {
      depth--;
      if (depth == 0) {
        return json.substring(braceStart, i + 1);
      }
    }
  }
  return "";
}

bool ensureNvs() {
  if (nvsReady) return true;
  nvsReady = prefs.begin("jamur", false);
  return nvsReady;
}

void cetakInfoJaringan(const char* label) {
  Serial.printf("[WIFI][%s] SSID: %s | Status: %d | IP: %s | MAC: %s | RSSI: %d dBm\n",
                label,
                WIFI_SSID,
                WiFi.status(),
                WiFi.localIP().toString().c_str(),
                WiFi.macAddress().c_str(),
                WiFi.RSSI());
}

bool ensureWiFi() {
  if (WiFi.status() == WL_CONNECTED) {
    if (!wifiPernahTerhubung) {
      wifiPernahTerhubung = true;
      cetakInfoJaringan("CONNECTED");
    }
    return true;
  }

  if (wifiPernahTerhubung) {
    wifiPernahTerhubung = false;
    Serial.println("[WIFI] Koneksi terputus!");
  }

  unsigned long sekarang = millis();
  if (sekarang - waktuReconnectTerakhir >= JEDA_RECONNECT_WIFI_MS) {
    waktuReconnectTerakhir = sekarang;
    WiFi.disconnect();
    WiFi.reconnect();
    Serial.printf("[WIFI] Mencoba menyambungkan ulang ke '%s'...\n", WIFI_SSID);
  }
  return false;
}

bool ensureRegistered() {
  if (deviceToken != "" && deviceCode != "") {
    return true;
  }

  if (ensureNvs()) {
    deviceToken = prefs.getString("token", "");
    deviceCode  = prefs.getString("code", "");
    if (deviceToken != "" && deviceCode != "") {
      statusApiSingkat = "NVS-OK";
      Serial.printf("[REG] Token dimuat dari NVS | device_code: %s\n", deviceCode.c_str());
      return true;
    }
  }

  if (WiFi.status() != WL_CONNECTED) {
    statusApiSingkat = "NO-WIFI";
    return false;
  }

  String mac = WiFi.macAddress();
  String fallbackCode = "ESP-" + mac;
  String url = String(API_BASE) + "/api/v1/devices/register";

  WiFiClientSecure client;
  client.setInsecure();

  HTTPClient http;
  http.setTimeout(HTTP_TIMEOUT_MS);
  if (!http.begin(client, url)) {
    statusApiSingkat = "BEGIN-ERR";
    Serial.println("[REG] Gagal inisialisasi HTTPClient.");
    return false;
  }
  http.addHeader("Content-Type", "application/json");

  String body = "{\"mac\":\"" + mac + "\",\"name\":\"Kumbung " + mac.substring(0, 8) + "\"}";
  Serial.printf("[REG] POST %s | Body: %s\n", url.c_str(), body.c_str());

  int code = http.POST(body);
  String resp = (code > 0) ? http.getString() : "";

  if (code == 201 || code == 200) {
    String parsedCode  = ekstrakFieldJson(resp, "code");
    String parsedToken = ekstrakFieldJson(resp, "api_token");

    if (parsedCode == "") {
      parsedCode = fallbackCode;
    }

    if (parsedToken != "") {
      deviceCode  = parsedCode;
      deviceToken = parsedToken;
      statusApiSingkat = "REG-OK";

      if (ensureNvs()) {
        prefs.putString("code", deviceCode);
        prefs.putString("token", deviceToken);
      }

      Serial.printf("[REG] Berhasil (HTTP %d) | device_code: %s\n", code, deviceCode.c_str());
      http.end();
      return true;
    } else {
      statusApiSingkat = "NO-TOK";
      Serial.printf("[REG] HTTP %d tapi api_token tidak ditemukan | Resp: %s\n", code, resp.c_str());
    }
  } else {
    statusApiSingkat = "ERR-" + String(code);
    Serial.printf("[REG] Gagal (HTTP %d: %s) | Resp: %s\n",
                  code,
                  http.errorToString(code).c_str(),
                  resp.c_str());
  }

  http.end();
  return false;
}

// Terapkan konfigurasi dari server ke variabel lokal.
void terapkanKonfigurasi(const String& json) {
  String mode = ekstrakFieldJson(json, "control_mode");
  if (mode == "MANUAL") {
    cfgManual = true;
  } else if (mode == "AUTO") {
    cfgManual = false;
  }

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
  if (manualEnabled) {
    cfgManual = true;
  }

  Serial.printf("[CONFIG] Mode:%s | T ON:%.1f OFF:%.1f | RH ON:%.1f OFF:%.1f | Manual T:%s RH:%s\n",
                cfgManual ? "MANUAL" : "AUTO",
                cfgSuhuOn, cfgSuhuOff, cfgRhOn, cfgRhOff,
                cfgManualSuhu ? "ON" : "OFF",
                cfgManualRh ? "ON" : "OFF");
}

// Ambil konfigurasi terbaru dari server (GET /config).
void ambilKonfigurasi() {
  if (WiFi.status() != WL_CONNECTED) return;
  if (!ensureRegistered()) return;

  String url = String(API_BASE) + "/api/v1/devices/" + deviceCode + "/config";

  WiFiClientSecure client;
  client.setInsecure();

  HTTPClient http;
  http.setTimeout(HTTP_TIMEOUT_MS);
  if (!http.begin(client, url)) {
    Serial.println("[CONFIG] Gagal inisialisasi HTTPClient.");
    return;
  }
  http.addHeader("Authorization", "Bearer " + deviceToken);

  int code = http.GET();
  if (code == 200) {
    String resp = http.getString();
    terapkanKonfigurasi(resp);
  } else {
    Serial.printf("[CONFIG] Gagal ambil konfigurasi (HTTP %d: %s)\n",
                  code,
                  http.errorToString(code).c_str());
  }
  http.end();
}

void kirimTelemetri(float t, float h, bool relayTemp, bool relayRh, bool ledOn) {
  if (WiFi.status() != WL_CONNECTED) {
    statusApiSingkat = "NO-WIFI";
    Serial.println("[TELEMETRY] Dilewati: WiFi belum terhubung.");
    return;
  }

  if (!ensureRegistered()) {
    Serial.println("[TELEMETRY] Dilewati: perangkat belum terdaftar / token belum ada.");
    return;
  }

  String url = String(API_BASE) + "/api/v1/telemetry";
  WiFiClientSecure client;
  client.setInsecure();

  HTTPClient http;
  http.setTimeout(HTTP_TIMEOUT_MS);
  if (!http.begin(client, url)) {
    statusApiSingkat = "BEGIN-ERR";
    Serial.println("[TELEMETRY] Gagal inisialisasi HTTPClient.");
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
  payload += "\"uptime\":" + String(millis() / 1000) + ",";
  float daya = (relayTemp ? DAYA_RELAY_SUHU : 0.0) + (relayRh ? DAYA_RELAY_RH : 0.0) + (ledOn ? DAYA_LED : 0.0);
  payload += "\"power_watt\":" + String(daya, 1);
  payload += "}";

  int code = http.POST(payload);
  String resp = (code > 0) ? http.getString() : "";

  if (code == 201 || code == 200) {
    statusApiSingkat = "TX-OK";

    // Konfigurasi (ambang + override) ikut dikirim pada respons telemetri.
    String cfgObj = ekstrakObjekJson(resp, "config");
    if (cfgObj != "") {
      terapkanKonfigurasi(cfgObj);
    }

    Serial.printf("[TELEMETRY] Sukses (HTTP %d) | Code: %s | T: %.1fC | RH: %.1f%% | RSSI: %d dBm\n",
                  code,
                  deviceCode.c_str(),
                  t,
                  h,
                  WiFi.RSSI());
  } else {
    statusApiSingkat = "TX-" + String(code);
    Serial.printf("[TELEMETRY] Gagal (HTTP %d: %s) | Payload: %s | Resp: %s\n",
                  code,
                  http.errorToString(code).c_str(),
                  payload.c_str(),
                  resp.c_str());
  }
  http.end();
}

// ==========================================
// 7. FUNGSI AKTUATOR LOKAL
// ==========================================
void tulisPinAktuator(int pin, bool aktif, bool activeLow) {
  if (activeLow) {
    digitalWrite(pin, aktif ? LOW : HIGH);
  } else {
    digitalWrite(pin, aktif ? HIGH : LOW);
  }
}

void setMotorSuhu(bool nyalakan) {
  motorSuhuJalan = nyalakan;
  tulisPinAktuator(RELAY_SUHU_PIN, motorSuhuJalan, RELAY_SUHU_ACTIVE_LOW);
}

void setMotorRh(bool nyalakan) {
  motorRhJalan = nyalakan;
  tulisPinAktuator(RELAY_RH_PIN, motorRhJalan, RELAY_RH_ACTIVE_LOW);
}

void updateLedIndikator() {
  bool adaMotorJalan = motorSuhuJalan || motorRhJalan;
  tulisPinAktuator(LED_PIN, adaMotorJalan, LED_ACTIVE_LOW);
}

// Terapkan kontrol sesuai mode (MANUAL override / AUTO histeresis).
void terapkanKontrol() {
  if (cfgManual) {
    setMotorSuhu(cfgManualSuhu);
    setMotorRh(cfgManualRh);
    return;
  }

  if (suhuTerakhir >= cfgSuhuOn) {
    setMotorSuhu(true);
  } else if (suhuTerakhir <= cfgSuhuOff) {
    setMotorSuhu(false);
  }

  if (lembapTerakhir >= cfgRhOff) {
    setMotorRh(false);
  } else if (lembapTerakhir <= cfgRhOn) {
    setMotorRh(true);
  }
}

// ==========================================
// 8. TAMPILAN OLED BERIKON
// ==========================================
void tampilkanOled() {
  bool wifiOk = (WiFi.status() == WL_CONNECTED);

  display.clearDisplay();
  display.setTextSize(1);
  display.setTextColor(SH110X_WHITE);

  // Baris status atas: Ikon WiFi + Status Relay + Ikon Cloud API
  display.drawBitmap(0, 0, wifiOk ? icon_wifi_on : icon_wifi_off, 12, 10, SH110X_WHITE);
  display.setCursor(16, 1);
  display.print("T:");
  display.print(motorSuhuJalan ? "ON" : "OFF");
  display.print(" RH:");
  display.print(motorRhJalan ? "ON" : "OFF");

  if (statusApiSingkat == "TX-OK" || statusApiSingkat == "REG-OK" || statusApiSingkat == "NVS-OK") {
    display.drawBitmap(114, 0, icon_cloud_ok, 12, 10, SH110X_WHITE);
  } else {
    display.setCursor(102, 1);
    display.print("ERR");
  }

  display.drawLine(0, 12, 127, 12, SH110X_WHITE);

  // Bagian Suhu + Ikon Termometer
  display.drawBitmap(2, 18, icon_temp, 10, 14, SH110X_WHITE);
  display.setTextSize(2);
  display.setCursor(18, 17);
  if (isnan(suhuTerakhir)) {
    display.println("--.- C");
  } else {
    display.print(suhuTerakhir, 1);
    display.println(" C");
  }

  display.drawLine(0, 39, 127, 39, SH110X_WHITE);

  // Bagian Kelembapan (RH) + Ikon Tetes + Status Jaringan Singkat
  display.setTextSize(1);
  display.drawBitmap(2, 44, icon_rh, 10, 14, SH110X_WHITE);
  display.setCursor(18, 47);
  if (isnan(lembapTerakhir)) {
    display.print("RH:--.-%");
  } else {
    display.print("RH:");
    display.print(lembapTerakhir, 1);
    display.print("%");
  }

  display.setCursor(76, 47);
  display.print(wifiOk ? statusApiSingkat : "OFFLINE");

  display.display();
}

void setup() {
  Serial.begin(9600);
  delay(300);
  Serial.println("\n=== JamurSense IoT ESP32 Booting ===");

  Wire.begin(21, 22);

  pinMode(RELAY_SUHU_PIN, OUTPUT);
  pinMode(RELAY_RH_PIN, OUTPUT);
  pinMode(LED_PIN, OUTPUT);

  setMotorSuhu(false);
  setMotorRh(false);
  updateLedIndikator();

  if (!display.begin(I2C_ADDR, true)) {
    Serial.println("[ERROR] OLED SH1106 gagal diinisialisasi!");
    while (true) {
      delay(1000);
    }
  }

  dht.begin();
  delay(2000);

  display.clearDisplay();
  display.drawBitmap(58, 4, icon_wifi_on, 12, 10, SH110X_WHITE);
  display.setTextSize(1);
  display.setTextColor(SH110X_WHITE);
  display.setCursor(22, 20);
  display.println("JamurSense IoT");
  display.setCursor(8, 36);
  display.println("T>=50C ON | RH<50% ON");
  display.setCursor(14, 50);
  display.println("Menghubungkan WiFi..");
  display.display();

  WiFi.mode(WIFI_STA);
  WiFi.setAutoReconnect(true);
  WiFi.begin(WIFI_SSID, WIFI_PASS);

  Serial.printf("[WIFI] Menghubungkan ke '%s' (pass: %s)...\n",
                WIFI_SSID,
                strlen(WIFI_PASS) > 0 ? "TERISI" : "KOSONG");

  unsigned long mulaiWifi = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - mulaiWifi < 15000) {
    delay(500);
    Serial.print(".");
  }
  Serial.println();

  if (WiFi.status() == WL_CONNECTED) {
    wifiPernahTerhubung = true;
    cetakInfoJaringan("BOOT-OK");
    if (!ensureRegistered()) {
      Serial.println("[REG] Registrasi gagal saat boot, akan dicoba lagi otomatis.");
    } else {
      // Ambil konfigurasi awal (ambang + mode) dari server.
      ambilKonfigurasi();
      waktuConfigTerakhir = millis();
      terapkanKontrol();
      updateLedIndikator();
    }
  } else {
    statusApiSingkat = "NO-WIFI";
    cetakInfoJaringan("BOOT-TIMEOUT");
    Serial.println("[PERINGATAN] WiFi belum terhubung saat boot, kontrol lokal tetap aktif.");
  }
}

void loop() {
  ensureWiFi();

  // Ambil konfigurasi terbaru dari server secara berkala.
  if (millis() - waktuConfigTerakhir >= JEDA_CONFIG_MS) {
    waktuConfigTerakhir = millis();
    ambilKonfigurasi();
  }

  if (millis() - waktuBacaTerakhir < JEDA_BACA_MS) {
    return;
  }
  waktuBacaTerakhir = millis();

  float kelembapan = dht.readHumidity();
  float suhu = dht.readTemperature();

  bool dataValid = !isnan(suhu) && !isnan(kelembapan) &&
                   suhu >= -40.0 && suhu <= 80.0 &&
                   kelembapan >= 0.0 && kelembapan <= 100.0;

  if (dataValid) {
    suhuTerakhir = suhu;
    lembapTerakhir = kelembapan;

    terapkanKontrol();
    updateLedIndikator();
    bool ledOn = motorSuhuJalan || motorRhJalan;

    kirimTelemetri(suhuTerakhir, lembapTerakhir, motorSuhuJalan, motorRhJalan, ledOn);

    Serial.printf("[SENSOR] Suhu: %.1f C (MtrT: %s) | RH: %.1f %% (MtrRH: %s) | LED: %s | Mode: %s | IP: %s\n",
                  suhuTerakhir,
                  motorSuhuJalan ? "ON" : "OFF",
                  lembapTerakhir,
                  motorRhJalan ? "ON" : "OFF",
                  ledOn ? "ON" : "OFF",
                  cfgManual ? "MANUAL" : "AUTO",
                  WiFi.localIP().toString().c_str());
  } else {
    Serial.println("[PERINGATAN] Pembacaan DHT22 tidak valid/NaN, data dilewati");
  }

  // Saat mode manual, tetap terapkan override walau sensor belum valid.
  if (cfgManual) {
    terapkanKontrol();
    updateLedIndikator();
  }

  tampilkanOled();
}