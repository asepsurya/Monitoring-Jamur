<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\DeviceCommandRequest;
use App\Http\Requests\Api\RegisterDeviceRequest;
use App\Models\Device;
use App\Services\DeviceStatusService;
use App\Services\EnergyService;
use App\Services\Monitoring\DemoSimulator;
use App\Services\Monitoring\ExternalApiService;
use App\Services\Monitoring\MonitoringMode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    /**
     * Auto-registrasi perangkat berdasarkan alamat MAC.
     * Idempoten: MAC yang sudah terdaftar mengembalikan token yang sama.
     */
    public function register(RegisterDeviceRequest $request): JsonResponse
    {
        $code = $request->resolveCode();
        $mac = $request->normalizedMac();

        $device = Device::query()->firstOrCreate(
            ['code' => $code],
            [
                'name' => $request->input('name') ?: ('Kumbung '.$code),
                'mac' => $mac !== '' ? $mac : null,
                'api_token' => Device::generateApiToken(),
            ]
        );

        // Lengkapi MAC untuk perangkat lama yang belum menyimpannya.
        if ($mac !== '' && ! $device->mac) {
            $device->mac = $mac;
            $device->save();
        }

        return response()->json([
            'success' => true,
            'message' => $device->wasRecentlyCreated
                ? 'Perangkat berhasil didaftarkan otomatis.'
                : 'Perangkat sudah terdaftar, token dikembalikan.',
            'data' => [
                'code' => $device->code,
                'name' => $device->name,
                'api_token' => $device->api_token,
                'mac' => $request->normalizedMac() ?: null,
            ],
        ], $device->wasRecentlyCreated ? 201 : 200);
    }

    public function config(Request $request, string $device_code): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device')
            ?? Device::query()->where('code', $device_code)->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => $device->toConfigPayload(),
        ]);
    }

    public function command(DeviceCommandRequest $request, string $device_code): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device')
            ?? Device::query()->where('code', $device_code)->firstOrFail();

        $device->update($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Perintah & konfigurasi perangkat berhasil diperbarui.',
            'data' => $device->fresh()->toConfigPayload(),
        ]);
    }

    public function readings(
        Request $request,
        string $device_code,
        DeviceStatusService $statusService,
        MonitoringMode $modeService,
        DemoSimulator $demo,
        ExternalApiService $api,
        EnergyService $energy,
    ): JsonResponse {
        $statusService->syncOfflineDevices();

        $validated = $request->validate([
            'range' => ['sometimes', 'string', 'in:1h,24h,7d'],
            'limit' => ['sometimes', 'integer', 'between:10,1000'],
        ]);

        $device = Device::query()->where('code', $device_code)->firstOrFail();
        $range = $validated['range'] ?? '1h';
        $limit = (int) ($validated['limit'] ?? 240);

        // Selaraskan sumber data sesuai mode aktif sebelum membaca dari DB.
        if ($modeService->isReal($request)) {
            if ($api->isConfigured()) {
                $api->syncReadings($device, $range, $limit);
            }
            $device->refresh();
        } else {
            $demo->tickFor($device);
            $device->refresh();
        }

        $since = match ($range) {
            '24h' => now()->subHours(24),
            '7d' => now()->subDays(7),
            default => now()->subHour(),
        };

        $readings = $device->readings()
            ->where('recorded_at', '>=', $since)
            ->orderBy('recorded_at', 'desc')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values();

        $energyDeltas = $energy->energyDeltas($device);

        $readings = $readings->map(fn ($r) => [
            'id' => $r->id,
            'temperature' => $r->temperature,
            'humidity' => $r->humidity,
            'relay_temp_on' => $r->relay_temp_on,
            'relay_rh_on' => $r->relay_rh_on,
            'led_on' => $r->led_on,
            'rssi' => $r->rssi,
            'uptime' => $r->uptime,
            'power_watt' => $r->power_watt,
            'energy_wh' => $energyDeltas[$r->id] ?? 0.0,
            'recorded_at' => $r->recorded_at->toIso8601String(),
            'label' => $range === '7d'
                ? $r->recorded_at->format('d/m H:i')
                : $r->recorded_at->format('H:i:s'),
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'device' => [
                    'code' => $device->code,
                    'name' => $device->name,
                    'location' => $device->location,
                    'mushroom_type' => $device->mushroom_type,
                    'status_online' => $device->isEffectivelyOnline(),
                    'last_seen_at' => $device->last_seen_at?->toIso8601String(),
                    'last_seen_human' => $device->last_seen_at?->diffForHumans(),
                    'latest_temperature' => $device->latest_temperature,
                    'latest_humidity' => $device->latest_humidity,
                    'latest_relay_temp_on' => $device->latest_relay_temp_on,
                    'latest_relay_rh_on' => $device->latest_relay_rh_on,
                    'latest_led_on' => $device->latest_led_on,
                    'latest_rssi' => $device->latest_rssi,
                    'latest_wifi_ssid' => $device->latest_wifi_ssid,
                    'latest_wifi_speed' => $device->latest_wifi_speed,
                    'latest_uptime' => $device->latest_uptime,
                    'energy_total_kwh' => $energy->energyKwh($device),
                    'energy_today_kwh' => $energy->energyKwh($device, now()->startOfDay()),
                    'control_mode' => $device->control_mode,
                    'manual_relay_temp' => $device->manual_relay_temp,
                    'manual_relay_rh' => $device->manual_relay_rh,
                    'thresholds' => [
                        'temp_on' => $device->temp_on_threshold,
                        'temp_off' => $device->temp_off_threshold,
                        'rh_on' => $device->rh_on_threshold,
                        'rh_off' => $device->rh_off_threshold,
                    ],
                ],
                'range' => $range,
                'count' => $readings->count(),
                'readings' => $readings,
            ],
        ]);
    }
}
