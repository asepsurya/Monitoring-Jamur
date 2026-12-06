<?php

namespace App\Services\Monitoring;

use App\Models\Device;
use App\Models\SensorReading;
use App\Services\DeviceStatusService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DemoSimulator
{
    public function __construct(private DeviceStatusService $statusService)
    {
    }

    /**
     * Generate satu pembacaan simulasi baru untuk setiap perangkat.
     * Dipanggil saat dashboard dimuat / endpoint readings dipolling dalam mode demo.
     */
    public function tick(): void
    {
        Device::query()->orderBy('id')->get()->each(fn (Device $device) => $this->tickFor($device));
    }

    /**
     * Generate pembacaan simulasi untuk satu perangkat (dengan throttle interval).
     */
    public function tickFor(Device $device): ?SensorReading
    {
        $intervalMs = max(500, (int) config('monitoring.demo.interval_ms', 2500));

        if ($device->last_seen_at && $device->last_seen_at->gt(now()->subMilliseconds($intervalMs))) {
            return null;
        }

        $config = config('monitoring.demo');
        $phase = ($device->id % 17) + (now()->timestamp / 12);

        $temperature = round(
            $config['temp_base'] + sin($phase * 0.35) * $config['temp_amplitude'] + (mt_rand(-8, 8) / 10),
            1
        );
        $humidity = round(
            $config['rh_base'] - cos($phase * 0.30) * $config['rh_amplitude'] + (mt_rand(-8, 8) / 10),
            1
        );

        // Histeresis suhu: >= ON ON, <= OFF OFF
        $relayTemp = $device->latest_relay_temp_on;
        if ($temperature >= $device->temp_on_threshold) {
            $relayTemp = true;
        } elseif ($temperature <= $device->temp_off_threshold) {
            $relayTemp = false;
        }

        // RH: < ON ON, >= OFF OFF
        $relayRh = $device->latest_relay_rh_on;
        if ($humidity < $device->rh_on_threshold) {
            $relayRh = true;
        } elseif ($humidity >= $device->rh_off_threshold) {
            $relayRh = false;
        }

        // Override manual: perangkat mengikuti nilai manual saat mode MANUAL
        if ($device->control_mode === Device::MODE_MANUAL) {
            $relayTemp = (bool) $device->manual_relay_temp;
            $relayRh = (bool) $device->manual_relay_rh;
        }

        $ledOn = $relayTemp || $relayRh;
        $recordedAt = Carbon::now();

        return DB::transaction(function () use ($device, $temperature, $humidity, $relayTemp, $relayRh, $ledOn, $recordedAt) {
            $reading = SensorReading::create([
                'device_id' => $device->id,
                'temperature' => $temperature,
                'humidity' => $humidity,
                'relay_temp_on' => $relayTemp,
                'relay_rh_on' => $relayRh,
                'led_on' => $ledOn,
                'rssi' => -55 + (mt_rand(0, 8)),
                'uptime' => (int) ($device->latest_uptime ?? 36000) + 3,
                'recorded_at' => $recordedAt,
            ]);

            $device->update([
                'status_online' => true,
                'last_seen_at' => $recordedAt,
                'latest_temperature' => $temperature,
                'latest_humidity' => $humidity,
                'latest_relay_temp_on' => $relayTemp,
                'latest_relay_rh_on' => $relayRh,
                'latest_led_on' => $ledOn,
                'latest_rssi' => $reading->rssi,
                'latest_uptime' => $reading->uptime,
            ]);

            $this->statusService->evaluateTelemetryAlerts($device, (float) $temperature, (float) $humidity, $recordedAt);

            return $reading;
        });
    }
}