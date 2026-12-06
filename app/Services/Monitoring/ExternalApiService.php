<?php

namespace App\Services\Monitoring;

use App\Models\Device;
use App\Models\SensorReading;
use App\Services\DeviceStatusService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExternalApiService
{
    public function __construct(private DeviceStatusService $statusService)
    {
    }

    /**
     * Tarik daftar perangkat + snapshot terbaru dari API eksternal, lalu upsert ke DB.
     * Mengembalikan true bila sinkronisasi berhasil dijalankan.
     */
    public function syncDevices(bool $force = false): bool
    {
        $baseUrl = $this->baseUrl();
        if ($baseUrl === null) {
            return false;
        }

        if (! $force && ! Cache::add('monitoring:sync:devices', true, $this->ttl('devices_ttl', 10))) {
            return false;
        }

        try {
            $response = Http::withToken((string) config('monitoring.api.key'))
                ->acceptJson()
                ->timeout($this->timeout())
                ->withOptions(['verify' => (bool) config('monitoring.api.verify_ssl', true)])
                ->get($baseUrl.'/devices');

            if (! $response->ok()) {
                Log::warning('[Monitoring] Gagal sinkronisasi perangkat dari API eksternal.', [
                    'status' => $response->status(),
                ]);
                return false;
            }

            $devices = $response->json('data', []);
            if (! is_array($devices)) {
                return false;
            }

            foreach ($devices as $payload) {
                $this->upsertDevice((array) $payload);
            }

            return true;
        } catch (ConnectionException|Throwable $e) {
            Log::warning('[Monitoring] API eksternal tidak dapat dihubungi: '.$e->getMessage());
            return false;
        }
    }

    /**
     * Tarik pembacaan terbaru untuk satu perangkat dari API eksternal, lalu simpan yang baru.
     */
    public function syncReadings(Device $device, string $range = '1h', int $limit = 240, bool $force = false): bool
    {
        $baseUrl = $this->baseUrl();
        if ($baseUrl === null) {
            return false;
        }

        if (! $force && ! Cache::add('monitoring:sync:readings:'.$device->id, true, $this->ttl('readings_ttl', 3))) {
            return false;
        }

        try {
            $response = Http::withToken((string) config('monitoring.api.key'))
                ->acceptJson()
                ->timeout($this->timeout())
                ->withOptions(['verify' => (bool) config('monitoring.api.verify_ssl', true)])
                ->get($baseUrl.'/devices/'.rawurlencode($device->code).'/readings', [
                    'range' => $range,
                    'limit' => $limit,
                ]);

            if (! $response->ok()) {
                Log::warning('[Monitoring] Gagal sinkronisasi readings dari API eksternal.', [
                    'device' => $device->code,
                    'status' => $response->status(),
                ]);
                return false;
            }

            $readings = $response->json('data.readings', $response->json('data', []));
            if (! is_array($readings)) {
                return false;
            }

            foreach ($readings as $payload) {
                $this->storeReading($device, (array) $payload);
            }

            return true;
        } catch (ConnectionException|Throwable $e) {
            Log::warning('[Monitoring] API eksternal tidak dapat dihubungi: '.$e->getMessage());
            return false;
        }
    }

    /**
     * Tarik langsung dari API eksternal & simpan ke DB: daftar perangkat + readings
     * perangkat aktif (atau seluruh perangkat bila $allDevices true).
     *
     * @return array{devices: bool, readings: int, failed: int}
     */
    public function syncAll(bool $force = true, ?Device $activeDevice = null, bool $allDevices = false): array
    {
        $result = ['devices' => false, 'readings' => 0, 'failed' => 0];

        $result['devices'] = $this->syncDevices($force);

        $devices = $allDevices
            ? Device::query()->orderBy('id')->get()
            : collect([$activeDevice])->filter();

        foreach ($devices as $device) {
            if ($this->syncReadings($device, '1h', 240, $force)) {
                $result['readings']++;
            } else {
                $result['failed']++;
            }
        }

        return $result;
    }

    private function upsertDevice(array $payload): void
    {
        $code = $payload['code'] ?? $payload['device_code'] ?? null;
        if (! $code) {
            return;
        }

        $thresholds = (array) ($payload['thresholds'] ?? []);
        $lastSeen = $payload['last_seen_at'] ?? null;

        $attributes = [
            'name' => $payload['name'] ?? $code,
            'location' => $payload['location'] ?? null,
            'mushroom_type' => $payload['mushroom_type'] ?? null,
            'status_online' => (bool) ($payload['status_online'] ?? false),
            'last_seen_at' => $lastSeen ? Carbon::parse($lastSeen) : now(),
            'latest_temperature' => $payload['latest_temperature'] ?? null,
            'latest_humidity' => $payload['latest_humidity'] ?? null,
            'latest_relay_temp_on' => (bool) ($payload['latest_relay_temp_on'] ?? false),
            'latest_relay_rh_on' => (bool) ($payload['latest_relay_rh_on'] ?? false),
            'latest_led_on' => (bool) ($payload['latest_led_on'] ?? false),
            'latest_rssi' => $payload['latest_rssi'] ?? null,
            'latest_uptime' => $payload['latest_uptime'] ?? null,
            'control_mode' => $payload['control_mode'] ?? Device::MODE_AUTO,
        ];

        if (isset($thresholds['temp_on'])) {
            $attributes['temp_on_threshold'] = $thresholds['temp_on'];
        }
        if (isset($thresholds['temp_off'])) {
            $attributes['temp_off_threshold'] = $thresholds['temp_off'];
        }
        if (isset($thresholds['rh_on'])) {
            $attributes['rh_on_threshold'] = $thresholds['rh_on'];
        }
        if (isset($thresholds['rh_off'])) {
            $attributes['rh_off_threshold'] = $thresholds['rh_off'];
        }

        Device::updateOrCreate(
            ['code' => $code],
            $attributes + ['api_token' => Device::generateApiToken()]
        );
    }

    private function storeReading(Device $device, array $payload): void
    {
        $recordedAt = $payload['recorded_at'] ?? $payload['recordedAt'] ?? null;
        if (! $recordedAt || ! isset($payload['temperature'], $payload['humidity'])) {
            return;
        }

        $recordedAt = Carbon::parse($recordedAt);

        SensorReading::updateOrCreate(
            ['device_id' => $device->id, 'recorded_at' => $recordedAt],
            [
                'temperature' => (float) $payload['temperature'],
                'humidity' => (float) $payload['humidity'],
                'relay_temp_on' => (bool) ($payload['relay_temp_on'] ?? false),
                'relay_rh_on' => (bool) ($payload['relay_rh_on'] ?? false),
                'led_on' => (bool) ($payload['led_on'] ?? false),
                'rssi' => $payload['rssi'] ?? null,
                'uptime' => $payload['uptime'] ?? null,
            ]
        );

        $device->update([
            'status_online' => true,
            'last_seen_at' => $recordedAt,
            'latest_temperature' => (float) $payload['temperature'],
            'latest_humidity' => (float) $payload['humidity'],
            'latest_relay_temp_on' => (bool) ($payload['relay_temp_on'] ?? false),
            'latest_relay_rh_on' => (bool) ($payload['relay_rh_on'] ?? false),
            'latest_led_on' => (bool) ($payload['led_on'] ?? false),
            'latest_rssi' => $payload['rssi'] ?? $device->latest_rssi,
            'latest_uptime' => $payload['uptime'] ?? $device->latest_uptime,
        ]);

        $this->statusService->evaluateTelemetryAlerts(
            $device,
            (float) $payload['temperature'],
            (float) $payload['humidity'],
            $recordedAt
        );
    }

    private function baseUrl(): ?string
    {
        $baseUrl = rtrim((string) config('monitoring.api.base_url', ''), '/');

        return $baseUrl === '' ? null : $baseUrl;
    }

    /**
     * Apakah API eksternal dikonfigurasi (mode real tarik dari server lain).
     * Bila false, dashboard mode real cukup membaca DB (data langsung dari ESP32).
     */
    public function isConfigured(): bool
    {
        return rtrim((string) config('monitoring.api.base_url', ''), '/') !== '';
    }

    private function timeout(): int
    {
        return max(1, (int) config('monitoring.api.timeout', 10));
    }

    private function ttl(string $key, int $default): int
    {
        return max(1, (int) config('monitoring.sync.'.$key, $default));
    }
}