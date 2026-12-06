<?php

namespace App\Services;

use App\Models\Device;
use App\Models\DeviceAlert;
use Illuminate\Support\Carbon;

class DeviceStatusService
{
    /**
     * Mark devices offline when last_seen_at exceeds their offline_timeout_seconds.
     * Returns the number of devices newly marked offline.
     */
    public function syncOfflineDevices(): int
    {
        $onlineDevices = Device::query()
            ->where('status_online', true)
            ->get();

        $markedCount = 0;

        foreach ($onlineDevices as $device) {
            if ($device->isEffectivelyOnline()) {
                continue;
            }

            $device->update(['status_online' => false]);
            $markedCount++;

            $this->openAlertIfAbsent(
                $device,
                DeviceAlert::TYPE_DEVICE_OFFLINE,
                DeviceAlert::SEVERITY_CRITICAL,
                sprintf(
                    'Perangkat %s (%s) terputus / tidak mengirim data melebihi %d detik.',
                    $device->name,
                    $device->code,
                    $device->offline_timeout_seconds
                )
            );
        }

        return $markedCount;
    }

    /**
     * Evaluate incoming telemetry values against device thresholds and manage alerts.
     */
    public function evaluateTelemetryAlerts(Device $device, float $temperature, float $humidity, Carbon $recordedAt): void
    {
        // Resolve any open offline alert since telemetry just arrived
        $this->resolveAlerts($device, DeviceAlert::TYPE_DEVICE_OFFLINE, $recordedAt);

        // Temperature high alert (with hysteresis)
        if ($temperature >= $device->temp_on_threshold) {
            $this->openAlertIfAbsent(
                $device,
                DeviceAlert::TYPE_TEMP_HIGH,
                DeviceAlert::SEVERITY_CRITICAL,
                sprintf(
                    'Suhu kumbung %s mencapai %.1f°C (>= %.1f°C). Aktuator suhu aktif.',
                    $device->name,
                    $temperature,
                    $device->temp_on_threshold
                )
            );
        } elseif ($temperature <= $device->temp_off_threshold) {
            $this->resolveAlerts($device, DeviceAlert::TYPE_TEMP_HIGH, $recordedAt);
        }

        // Humidity low alert (with hysteresis)
        if ($humidity < $device->rh_on_threshold) {
            $this->openAlertIfAbsent(
                $device,
                DeviceAlert::TYPE_RH_LOW,
                DeviceAlert::SEVERITY_WARNING,
                sprintf(
                    'Kelembapan kumbung %s turun ke %.1f%% (< %.1f%%). Misting aktif.',
                    $device->name,
                    $humidity,
                    $device->rh_on_threshold
                )
            );
        } elseif ($humidity >= $device->rh_off_threshold) {
            $this->resolveAlerts($device, DeviceAlert::TYPE_RH_LOW, $recordedAt);
        }
    }

    protected function openAlertIfAbsent(Device $device, string $type, string $severity, string $message): void
    {
        $exists = DeviceAlert::query()
            ->where('device_id', $device->id)
            ->where('type', $type)
            ->where('is_resolved', false)
            ->exists();

        if ($exists) {
            return;
        }

        DeviceAlert::create([
            'device_id' => $device->id,
            'type' => $type,
            'severity' => $severity,
            'message' => $message,
            'is_resolved' => false,
        ]);
    }

    protected function resolveAlerts(Device $device, string $type, Carbon $resolvedAt): void
    {
        DeviceAlert::query()
            ->where('device_id', $device->id)
            ->where('type', $type)
            ->where('is_resolved', false)
            ->update([
                'is_resolved' => true,
                'resolved_at' => $resolvedAt,
            ]);
    }
}
