<?php

namespace Database\Seeders;

use App\Models\Device;
use App\Models\DeviceAlert;
use App\Models\SensorReading;
use App\Models\User;
use Illuminate\Database\Seeder;

class DeviceSeeder extends Seeder
{
    public function run(): void
    {
        $demoUserId = User::query()->where('email', 'demo@jamursense.id')->value('id');

        $kumbung1 = Device::updateOrCreate(
            ['code' => 'KUMBUNG-01'],
            [
                'user_id' => $demoUserId,
                'name' => 'Kumbung Tiram Utama',
                'location' => 'Blok Utara — Lembang',
                'mushroom_type' => 'Jamur Tiram Putih',
                'status_online' => true,
                'last_seen_at' => now()->subSeconds(2),
                'temp_on_threshold' => 50.0,
                'temp_off_threshold' => 49.0,
                'rh_on_threshold' => 50.0,
                'rh_off_threshold' => 50.0,
                'telemetry_interval_ms' => 2500,
                'offline_timeout_seconds' => 30,
                'control_mode' => Device::MODE_AUTO,
                'manual_relay_temp' => false,
                'manual_relay_rh' => false,
                'api_token' => 'mjr_demo_kumbung01_token_1234567890abcdef',
            ]
        );

        $kumbung2 = Device::updateOrCreate(
            ['code' => 'KUMBUNG-02'],
            [
                'user_id' => $demoUserId,
                'name' => 'Kumbung Kuping B',
                'location' => 'Blok Selatan — Lembang',
                'mushroom_type' => 'Jamur Kuping Hitam',
                'status_online' => false,
                'last_seen_at' => now()->subMinutes(15),
                'temp_on_threshold' => 50.0,
                'temp_off_threshold' => 49.0,
                'rh_on_threshold' => 50.0,
                'rh_off_threshold' => 50.0,
                'telemetry_interval_ms' => 2500,
                'offline_timeout_seconds' => 30,
                'control_mode' => Device::MODE_AUTO,
                'manual_relay_temp' => false,
                'manual_relay_rh' => false,
                'api_token' => 'mjr_demo_kumbung02_token_abcdef1234567890',
            ]
        );

        // Seed 30 readings over the last 60 minutes for KUMBUNG-01
        if ($kumbung1->readings()->count() === 0) {
            $relayTemp = false;
            for ($i = 29; $i >= 0; $i--) {
                $recordedAt = now()->subMinutes($i * 2);
                $temp = round(47.8 + sin($i * 0.35) * 2.8, 1);
                $rh = round(53.0 - cos($i * 0.3) * 5.5, 1);

                // Hysteresis logic for Temp: >= 50.0 ON, <= 49.0 OFF
                if ($temp >= 50.0) {
                    $relayTemp = true;
                } elseif ($temp <= 49.0) {
                    $relayTemp = false;
                }

                // RH logic: < 50.0 ON, >= 50.0 OFF
                $relayRh = $rh < 50.0;
                $ledOn = $relayTemp || $relayRh;

                SensorReading::create([
                    'device_id' => $kumbung1->id,
                    'temperature' => $temp,
                    'humidity' => $rh,
                    'relay_temp_on' => $relayTemp,
                    'relay_rh_on' => $relayRh,
                    'led_on' => $ledOn,
                    'rssi' => -56 + ($i % 5),
                    'uptime' => 36000 - ($i * 120),
                    'recorded_at' => $recordedAt,
                ]);
            }

            $latest1 = $kumbung1->readings()->latest('recorded_at')->first();
            $kumbung1->update([
                'latest_temperature' => $latest1->temperature,
                'latest_humidity' => $latest1->humidity,
                'latest_relay_temp_on' => $latest1->relay_temp_on,
                'latest_relay_rh_on' => $latest1->relay_rh_on,
                'latest_led_on' => $latest1->led_on,
                'latest_rssi' => $latest1->rssi,
                'latest_uptime' => $latest1->uptime,
            ]);

            DeviceAlert::create([
                'device_id' => $kumbung1->id,
                'type' => DeviceAlert::TYPE_TEMP_HIGH,
                'severity' => DeviceAlert::SEVERITY_CRITICAL,
                'message' => 'Suhu kumbung Kumbung Tiram Utama sempat mencapai 50.5°C (>= 50.0°C). Aktuator suhu aktif.',
                'is_resolved' => true,
                'resolved_at' => now()->subMinutes(10),
            ]);
        }

        // Seed 20 readings for KUMBUNG-02 before it went offline
        if ($kumbung2->readings()->count() === 0) {
            for ($i = 19; $i >= 0; $i--) {
                $recordedAt = now()->subMinutes(15 + ($i * 3));
                $temp = round(46.5 + ($i % 4) * 0.6, 1);
                $rh = round(48.0 + ($i % 5) * 1.1, 1);
                $relayTemp = $temp >= 50.0;
                $relayRh = $rh < 50.0;

                SensorReading::create([
                    'device_id' => $kumbung2->id,
                    'temperature' => $temp,
                    'humidity' => $rh,
                    'relay_temp_on' => $relayTemp,
                    'relay_rh_on' => $relayRh,
                    'led_on' => $relayTemp || $relayRh,
                    'rssi' => -71,
                    'uptime' => 14500 - ($i * 180),
                    'recorded_at' => $recordedAt,
                ]);
            }

            $latest2 = $kumbung2->readings()->latest('recorded_at')->first();
            $kumbung2->update([
                'latest_temperature' => $latest2->temperature,
                'latest_humidity' => $latest2->humidity,
                'latest_relay_temp_on' => $latest2->relay_temp_on,
                'latest_relay_rh_on' => $latest2->relay_rh_on,
                'latest_led_on' => $latest2->led_on,
                'latest_rssi' => $latest2->rssi,
                'latest_uptime' => $latest2->uptime,
            ]);

            DeviceAlert::create([
                'device_id' => $kumbung2->id,
                'type' => DeviceAlert::TYPE_DEVICE_OFFLINE,
                'severity' => DeviceAlert::SEVERITY_CRITICAL,
                'message' => 'Perangkat Kumbung Kuping B (KUMBUNG-02) terputus / tidak mengirim data melebihi 30 detik.',
                'is_resolved' => false,
            ]);
        }
    }
}
