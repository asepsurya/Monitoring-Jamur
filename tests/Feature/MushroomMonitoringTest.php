<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\DeviceAlert;
use App\Models\SensorReading;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MushroomMonitoringTest extends TestCase
{
    use RefreshDatabase;

    private function createDevice(array $overrides = []): Device
    {
        return Device::create(array_merge([
            'code' => 'KUMBUNG-01',
            'name' => 'Kumbung Tiram Utama',
            'location' => 'Blok Utara',
            'mushroom_type' => 'Jamur Tiram Putih',
            'status_online' => true,
            'last_seen_at' => now(),
            'temp_on_threshold' => 50.0,
            'temp_off_threshold' => 49.0,
            'rh_on_threshold' => 50.0,
            'rh_off_threshold' => 50.0,
            'telemetry_interval_ms' => 2500,
            'offline_timeout_seconds' => 30,
            'control_mode' => Device::MODE_AUTO,
            'manual_relay_temp' => false,
            'manual_relay_rh' => false,
            'api_token' => 'mjr_test_token_kumbung01',
        ], $overrides));
    }

    public function test_telemetry_requires_valid_device_token(): void
    {
        $this->createDevice();

        $this->postJson('/api/v1/telemetry', [
            'device_code' => 'KUMBUNG-01',
            'temperature' => 48.5,
            'humidity' => 55.0,
            'relay_temp_on' => false,
            'relay_rh_on' => false,
            'led_on' => false,
        ])->assertStatus(401);
    }

    public function test_telemetry_rejects_mismatched_device_token(): void
    {
        $this->createDevice(['code' => 'KUMBUNG-01', 'api_token' => 'token-1']);
        $this->createDevice(['code' => 'KUMBUNG-02', 'api_token' => 'token-2']);

        $this->withHeader('Authorization', 'Bearer token-1')
            ->postJson('/api/v1/telemetry', [
                'device_code' => 'KUMBUNG-02',
                'temperature' => 48.5,
                'humidity' => 55.0,
                'relay_temp_on' => false,
                'relay_rh_on' => false,
                'led_on' => false,
            ])->assertStatus(403);
    }

    public function test_telemetry_stores_reading_updates_device_and_triggers_and_resolves_alerts(): void
    {
        $device = $this->createDevice();

        // Send high temperature & low humidity -> should create TEMP_HIGH and RH_LOW alerts
        $response = $this->withHeader('Authorization', 'Bearer ' . $device->api_token)
            ->postJson('/api/v1/telemetry', [
                'device_code' => 'KUMBUNG-01',
                'temperature' => 50.6,
                'humidity' => 46.2,
                'relay_temp_on' => true,
                'relay_rh_on' => true,
                'led_on' => true,
                'rssi' => -55,
                'uptime' => 1200,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.device_code', 'KUMBUNG-01')
            ->assertJsonPath('data.temperature', 50.6);

        $this->assertDatabaseCount('sensor_readings', 1);
        $this->assertDatabaseHas('device_alerts', [
            'device_id' => $device->id,
            'type' => DeviceAlert::TYPE_TEMP_HIGH,
            'is_resolved' => false,
        ]);
        $this->assertDatabaseHas('device_alerts', [
            'device_id' => $device->id,
            'type' => DeviceAlert::TYPE_RH_LOW,
            'is_resolved' => false,
        ]);

        // Send normalized reading -> should auto-resolve both alerts
        $this->withHeader('Authorization', 'Bearer ' . $device->api_token)
            ->postJson('/api/v1/telemetry', [
                'device_code' => 'KUMBUNG-01',
                'temperature' => 48.5,
                'humidity' => 52.0,
                'relay_temp_on' => false,
                'relay_rh_on' => false,
                'led_on' => false,
            ])->assertStatus(201);

        $this->assertEquals(
            0,
            DeviceAlert::where('device_id', $device->id)->where('is_resolved', false)->count()
        );
    }

    public function test_device_config_and_command_endpoints(): void
    {
        $device = $this->createDevice();

        $this->withHeader('X-Device-Token', $device->api_token)
            ->getJson('/api/v1/devices/KUMBUNG-01/config')
            ->assertOk()
            ->assertJsonPath('data.control_mode', 'AUTO')
            ->assertJsonPath('data.thresholds.temp_on', 50);

        // Invalid hysteresis: temp_off > temp_on
        $this->withHeader('Authorization', 'Bearer ' . $device->api_token)
            ->postJson('/api/v1/devices/KUMBUNG-01/command', [
                'temp_on_threshold' => 48.0,
                'temp_off_threshold' => 50.0,
            ])->assertStatus(422);

        // Valid manual override command
        $this->withHeader('Authorization', 'Bearer ' . $device->api_token)
            ->postJson('/api/v1/devices/KUMBUNG-01/command', [
                'control_mode' => 'MANUAL',
                'manual_relay_temp' => true,
                'manual_relay_rh' => false,
                'temp_on_threshold' => 51.0,
                'temp_off_threshold' => 49.5,
            ])->assertOk()
            ->assertJsonPath('data.control_mode', 'MANUAL')
            ->assertJsonPath('data.manual_override.enabled', true)
            ->assertJsonPath('data.manual_override.relay_temp_on', true)
            ->assertJsonPath('data.thresholds.temp_on', 51);
    }

    public function test_readings_and_alerts_endpoints_and_offline_detection(): void
    {
        $device = $this->createDevice([
            'status_online' => true,
            'last_seen_at' => now()->subMinutes(5),
            'offline_timeout_seconds' => 30,
        ]);

        SensorReading::create([
            'device_id' => $device->id,
            'temperature' => 48.0,
            'humidity' => 55.0,
            'relay_temp_on' => false,
            'relay_rh_on' => false,
            'led_on' => false,
            'recorded_at' => now()->subMinutes(10),
        ]);

        $this->getJson('/api/v1/devices/KUMBUNG-01/readings?range=1h')
            ->assertOk()
            ->assertJsonPath('data.count', 1)
            ->assertJsonPath('data.device.status_online', false);

        $this->getJson('/api/v1/alerts')
            ->assertOk()
            ->assertJsonPath('data.0.type', DeviceAlert::TYPE_DEVICE_OFFLINE);
    }

    public function test_web_dashboard_and_settings_pages_render(): void
    {
        $device = $this->createDevice();

        $this->get('/')->assertOk()->assertSee($device->name);
        $this->get("/devices/{$device->id}/settings")->assertOk()->assertSee($device->api_token);
    }

    public function test_can_delete_kumbung_from_web(): void
    {
        $device = $this->createDevice();

        $this->delete("/devices/{$device->id}")
            ->assertRedirect('/');

        $this->assertDatabaseMissing('devices', ['id' => $device->id]);
    }

    public function test_ajax_relay_switcher_and_auto_mode_endpoints(): void
    {
        $device = $this->createDevice();

        $this->postJson("/devices/{$device->id}/relay", [
            'relay' => 'temp',
            'state' => true,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.control_mode', 'MANUAL')
            ->assertJsonPath('data.manual_relay_temp', true);

        $this->postJson("/devices/{$device->id}/mode", [
            'mode' => 'AUTO',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.control_mode', 'AUTO');
    }
}
