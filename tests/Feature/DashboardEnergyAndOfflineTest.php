<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\SensorReading;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardEnergyAndOfflineTest extends TestCase
{
    use RefreshDatabase;

    private function createOwnedDevice(User $user, array $overrides = []): Device
    {
        return Device::create(array_merge([
            'user_id' => $user->id,
            'code' => 'KUMBUNG-ENERGY-01',
            'name' => 'Kumbung Uji Energi',
            'location' => 'Blok Tengah',
            'mushroom_type' => 'Jamur Tiram Putih',
            'status_online' => true,
            'last_seen_at' => now(),
            'latest_temperature' => 50.5,
            'latest_humidity' => 48.2,
            'latest_relay_temp_on' => true,
            'latest_relay_rh_on' => false,
            'latest_led_on' => true,
            'latest_rssi' => -58,
            'latest_wifi_ssid' => 'JamurWiFi',
            'latest_wifi_speed' => 72,
            'temp_on_threshold' => 50.0,
            'temp_off_threshold' => 49.0,
            'rh_on_threshold' => 50.0,
            'rh_off_threshold' => 50.0,
            'telemetry_interval_ms' => 2500,
            'offline_timeout_seconds' => 30,
            'control_mode' => Device::MODE_AUTO,
            'manual_relay_temp' => false,
            'manual_relay_rh' => false,
            'api_token' => 'mjr_test_energy_token_01',
        ], $overrides));
    }

    public function test_online_dashboard_displays_energy_usage_and_sensor_values(): void
    {
        $user = User::factory()->create();
        $device = $this->createOwnedDevice($user);

        // Two readings 30 minutes apart at 300 W -> 150 Wh = 0.150 kWh
        SensorReading::create([
            'device_id' => $device->id,
            'temperature' => 50.2,
            'humidity' => 49.0,
            'relay_temp_on' => true,
            'relay_rh_on' => false,
            'led_on' => true,
            'power_watt' => 300.0,
            'recorded_at' => now()->subMinutes(30),
        ]);

        SensorReading::create([
            'device_id' => $device->id,
            'temperature' => 50.5,
            'humidity' => 48.2,
            'relay_temp_on' => true,
            'relay_rh_on' => false,
            'led_on' => true,
            'power_watt' => 300.0,
            'recorded_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('dashboard', ['device' => $device->code]));

        $response->assertOk()
            ->assertSee('Keterangan Penggunaan Energi')
            ->assertSee('Daya Aktif Saat Ini')
            ->assertSee('Energi Hari Ini')
            ->assertSee('Energi Terpakai (Total)')
            ->assertSee('0.150')
            ->assertSee('300.0 W')
            ->assertSee('150.00 Wh')
            ->assertSee('50.5')
            ->assertSee('48.2')
            ->assertSee('ONLINE');

        $this->getJson("/api/v1/devices/{$device->code}/readings?range=1h")
            ->assertOk()
            ->assertJsonPath('data.device.status_online', true)
            ->assertJsonPath('data.device.energy_total_kwh', 0.15)
            ->assertJsonPath('data.device.energy_today_kwh', 0.15);
    }

    public function test_offline_dashboard_displays_dash_for_temperature_and_humidity(): void
    {
        $user = User::factory()->create();
        $device = $this->createOwnedDevice($user, [
            'status_online' => true,
            'last_seen_at' => now()->subMinutes(5),
            'offline_timeout_seconds' => 30,
            'latest_temperature' => 51.4,
            'latest_humidity' => 47.9,
            'latest_relay_temp_on' => true,
            'latest_led_on' => true,
        ]);

        SensorReading::create([
            'device_id' => $device->id,
            'temperature' => 51.4,
            'humidity' => 47.9,
            'relay_temp_on' => true,
            'relay_rh_on' => false,
            'led_on' => true,
            'power_watt' => 305.0,
            'recorded_at' => now()->subMinutes(5),
        ]);

        $response = $this->actingAs($user)->get(route('dashboard', ['device' => $device->code]));

        $response->assertOk()
            ->assertSee('OFFLINE')
            ->assertSee('Perangkat offline (0 W)')
            ->assertSee('0.0 W');

        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/<span id="card-temp"[^>]*>\s*-\s*<\/span>/', $html);
        $this->assertMatchesRegularExpression('/<span id="card-rh"[^>]*>\s*-\s*<\/span>/', $html);
        $this->assertMatchesRegularExpression('/<span id="temp-status-pill"[^>]*>\s*Offline\s*<\/span>/', $html);
        $this->assertMatchesRegularExpression('/<span id="rh-status-pill"[^>]*>\s*Offline\s*<\/span>/', $html);

        $this->getJson("/api/v1/devices/{$device->code}/readings?range=1h")
            ->assertOk()
            ->assertJsonPath('data.device.status_online', false);
    }
}
