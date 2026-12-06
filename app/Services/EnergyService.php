<?php

namespace App\Services;

use App\Models\Device;
use Illuminate\Support\Carbon;

class EnergyService
{
    /**
     * Total energi terpakai (kWh) berdasarkan daya (W) antar pembacaan.
     * Metode trapesium: energi += rata-rata daya * selisih waktu (jam).
     */
    public function energyKwh(Device $device, ?Carbon $from = null, ?Carbon $to = null): float
    {
        $readings = $device->readings()
            ->when($from, fn ($q) => $q->where('recorded_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('recorded_at', '<=', $to))
            ->orderBy('recorded_at')
            ->get(['power_watt', 'recorded_at']);

        $wh = 0.0;
        $prev = null;

        foreach ($readings as $reading) {
            if ($reading->power_watt !== null && $prev !== null && $prev->power_watt !== null) {
                $seconds = abs($reading->recorded_at->getTimestamp() - $prev->recorded_at->getTimestamp());
                $hours = $seconds / 3600;
                $avg = ($reading->power_watt + $prev->power_watt) / 2;
                $wh += $avg * $hours;
            }
            $prev = $reading;
        }

        return round($wh / 1000, 3);
    }

    /**
     * Energi per pembacaan (Wh) untuk ditampilkan di log.
     * Mengembalikan map [reading_id => Wh].
     *
     * @return array<int, float>
     */
    public function energyDeltas(Device $device): array
    {
        $readings = $device->readings()
            ->orderBy('recorded_at')
            ->get(['id', 'power_watt', 'recorded_at']);

        $deltas = [];
        $prev = null;

        foreach ($readings as $reading) {
            $delta = 0.0;
            if ($reading->power_watt !== null && $prev !== null && $prev->power_watt !== null) {
                $seconds = abs($reading->recorded_at->getTimestamp() - $prev->recorded_at->getTimestamp());
                $hours = $seconds / 3600;
                $avg = ($reading->power_watt + $prev->power_watt) / 2;
                $delta = $avg * $hours;
            }
            $deltas[$reading->id] = round($delta, 2);
            $prev = $reading;
        }

        return $deltas;
    }
}
