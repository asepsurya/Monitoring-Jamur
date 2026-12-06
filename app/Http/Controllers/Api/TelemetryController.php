<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreTelemetryRequest;
use App\Models\Device;
use App\Models\SensorReading;
use App\Services\DeviceStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TelemetryController extends Controller
{
    public function store(StoreTelemetryRequest $request, DeviceStatusService $statusService): JsonResponse
    {
        $validated = $request->validated();

        /** @var Device $device */
        $device = $request->attributes->get('device')
            ?? Device::query()->where('code', $validated['device_code'])->firstOrFail();

        $recordedAt = isset($validated['recorded_at'])
            ? Carbon::parse($validated['recorded_at'])
            : now();

        $reading = DB::transaction(function () use ($device, $validated, $recordedAt, $statusService, $request) {
            $reading = SensorReading::create([
                'device_id' => $device->id,
                'temperature' => $validated['temperature'],
                'humidity' => $validated['humidity'],
                'relay_temp_on' => (bool) $validated['relay_temp_on'],
                'relay_rh_on' => (bool) $validated['relay_rh_on'],
                'led_on' => (bool) $validated['led_on'],
                'rssi' => $validated['rssi'] ?? null,
                'uptime' => $validated['uptime'] ?? null,
                'power_watt' => $validated['power_watt'] ?? null,
                'recorded_at' => $recordedAt,
            ]);

            $device->update([
                'status_online' => true,
                'last_seen_at' => $recordedAt,
                'last_ip' => $request->ip(),
                'latest_temperature' => $validated['temperature'],
                'latest_humidity' => $validated['humidity'],
                'latest_relay_temp_on' => (bool) $validated['relay_temp_on'],
                'latest_relay_rh_on' => (bool) $validated['relay_rh_on'],
                'latest_led_on' => (bool) $validated['led_on'],
                'latest_rssi' => $validated['rssi'] ?? $device->latest_rssi,
                'latest_wifi_ssid' => $validated['wifi_ssid'] ?? $device->latest_wifi_ssid,
                'latest_wifi_speed' => $validated['wifi_speed'] ?? $device->latest_wifi_speed,
                'latest_uptime' => $validated['uptime'] ?? $device->latest_uptime,
            ]);

            $statusService->evaluateTelemetryAlerts(
                $device,
                (float) $validated['temperature'],
                (float) $validated['humidity'],
                $recordedAt
            );

            return $reading;
        });

        return response()->json([
            'success' => true,
            'message' => 'Telemetri berhasil disimpan.',
            'data' => [
                'reading_id' => $reading->id,
                'device_code' => $device->code,
                'temperature' => $reading->temperature,
                'humidity' => $reading->humidity,
                'relay_temp_on' => $reading->relay_temp_on,
                'relay_rh_on' => $reading->relay_rh_on,
                'led_on' => $reading->led_on,
                'power_watt' => $reading->power_watt,
                'recorded_at' => $reading->recorded_at->toIso8601String(),
                'config' => $device->fresh()->toConfigPayload(),
            ],
        ], 201);
    }
}
