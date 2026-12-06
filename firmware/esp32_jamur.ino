/*
 * JamurSense IoT — Firmware ESP32 (auto-register + auto-telemetry)
 * ------------------------------------------------------------------
 * Fitur:
 *  - device_code otomatis dari MAC (ESP-<MAC>)
 *  - token otomatis dari server saat pertama boot, disimpan di NVS (Preferences)
 *  - kirim telemetri periodik ke Laravel (POST /api/v1/telemetry)
 *  - ambil konfigurasi ambang & mode dari server (GET /api/v1/devices/<code>/config)
 *
 * Library: WiFi (built-in), HTTPClient (built-in), Preferences (built-in),
 *          DHT sensor library (Adafruit) + Adafruit Unified Sensor.
 *
 * Ganti: WIFI_SSID, WIFI_PASS, API_BASE.
 */

#include <WiFi.h>
#include <HTTPClient.h>
#include <Preferences.h>
#include <DHT.h>

const char* WIFI_SSID = "NAMA_WIFI";
const char* WIFI_PASS = "PASS_WIFI";

// Sesuaikan dengan APP_URL di .env (jangan pakai localhost dari ESP32;
// gunakan IP lokal PC, mis. http://192.168.1.10:8000, atau domain publik).
const char* API_BASE = "http://192.168.1.10:8000";

#define DHTPIN 4
#define DHTTYPE DHT22
DHT dht(DHTPIN, DHTTYPE);

#define RELAY_TEMP 5    // kipas / motor
#define RELAY_RH   18   // misting
#define LED_PIN    2

Preferences prefs;
String deviceCode = "";
String deviceToken = "";

unsigned long lastSend = 0;
const unsigned long INTERVAL = 2500; // ms

// Ambil ambang & mode dari server (opsional). Mengembalikan true bila sukses.
bool fetchConfig() {
  HTTPClient http;
  http.begin(String(API_BASE) + "/api/v1/devices/" + deviceCode + "/config");
  http.addHeader("Authorization", "Bearer " + deviceToken);
  int code = http.GET();
  if (code == 200) {
    String body = http.getString();
    // Parsing sederhana (tanpa library JSON):
    // ambang & control_mode dapat dipakai sesuai kebutuhan.
    Serial.println("Config: " + body);
    http.end();
    return true;
  }
  Serial.printf("Config gagal: %d\n", code);
  http.end();
  return false;
}

// Kirim satu pembacaan telemetri ke server.
bool sendTelemetry(float t, float h, bool relayTemp, bool relayRh, bool ledOn) {
  HTTPClient http;
  http.begin(String(API_BASE) + "/api/v1/telemetry");
  http.addHeader("Content-Type", "application/json");
  http.addHeader("Authorization", "Bearer " + deviceToken);

  String payload = "{";
  payload += "\"device_code\":\"" + deviceCode + "\",";
  payload += "\"temperature\":" + String(t, 1) + ",";
  payload += "\"humidity\":" + String(h, 1) + ",";
  payload += "\"relay_temp_on\":" + (relayTemp ? "true" : "false") + ",";
  payload += "\"relay_rh_on\":" + (relayRh ? "true" : "false") + ",";
  payload += "\"led_on\":" + (ledOn ? "true" : "false") + ",";
  payload += "\"rssi\":" + String(WiFi.RSSI()) + ",";
  payload += "\"uptime\":" + String(millis() / 1000);
  payload += "}";

  int code = http.POST(payload);
  Serial.printf("Telemetry -> %d\n", code);
  http.end();
  return code == 201;
}

// Auto-register berdasarkan MAC bila token belum ada di NVS.
bool ensureRegistered() {
  prefs.begin("jamur", false);
  deviceToken = prefs.getString("token", "");

  if (deviceToken != "") {
    deviceCode = prefs.getString("code", "ESP-UNKNOWN");
    Serial.println("Token tersimpan dipakai: " + deviceCode);
    return true;
  }

  String mac = WiFi.macAddress(); // AA:BB:CC:DD:EE:FF
  String macHex = mac;
  macHex.replace(":", "");

  HTTPClient http;
  http.begin(String(API_BASE) + "/api/v1/devices/register");
  http.addHeader("Content-Type", "application/json");
  String body = "{\"mac\":\"" + mac + "\",\"name\":\"Kumbung " + macHex.substring(0, 6) + "\"}";
  int code = http.POST(body);

  if (code == 201 || code == 200) {
    String resp = http.getString();
    // Ekstrak "code" dan "api_token" dari JSON (parsing sederhana).
    int c1 = resp.indexOf("\"code\":\"") + 8;
    int c2 = resp.indexOf("\"", c1);
    deviceCode = resp.substring(c1, c2);

    int t1 = resp.indexOf("\"api_token\":\"") + 13;
    int t2 = resp.indexOf("\"", t1);
    deviceToken = resp.substring(t1, t2);

    prefs.putString("code", deviceCode.c_str());
    prefs.putString("token", deviceToken.c_str());
    Serial.println("Terdaftar: " + deviceCode);
    http.end();
    return true;
  }

  Serial.printf("Register gagal: %d\n", code);
  http.end();
  return false;
}

void setup() {
  Serial.begin(115200);
  dht.begin();
  pinMode(RELAY_TEMP, OUTPUT);
  pinMode(RELAY_RH, OUTPUT);
  pinMode(LED_PIN, OUTPUT);

  WiFi.begin(WIFI_SSID, WIFI_PASS);
  while (WiFi.status() != WL_CONNECTED) { delay(500); Serial.print("."); }
  Serial.println("\nWiFi connected");

  if (!ensureRegistered()) {
    Serial.println("Registrasi gagal, cek server/API_BASE.");
  } else {
    fetchConfig();
  }
}

void loop() {
  if (deviceToken == "" || WiFi.status() != WL_CONNECTED) { delay(1000); return; }

  if (millis() - lastSend >= INTERVAL) {
    lastSend = millis();

    float t = dht.readTemperature();
    float h = dht.readHumidity();
    if (isnan(t) || isnan(h)) { Serial.println("Sensor gagal"); return; }

    bool relayTemp = (t >= 50.0);
    bool relayRh   = (h <  50.0);
    bool ledOn     = relayTemp || relayRh;

    digitalWrite(RELAY_TEMP, relayTemp);
    digitalWrite(RELAY_RH, relayRh);
    digitalWrite(LED_PIN, ledOn);

    sendTelemetry(t, h, relayTemp, relayRh, ledOn);
  }
}