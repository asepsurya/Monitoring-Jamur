<?php

namespace App\Console\Commands;

use App\Models\Device;
use App\Services\Monitoring\ExternalApiService;
use App\Services\Monitoring\MonitoringMode;
use Illuminate\Console\Command;

class SyncMonitoringData extends Command
{
    protected $signature = 'monitoring:sync {--all : Sinkronkan readings seluruh perangkat}';

    protected $description = 'Tarik langsung data dari API eksternal (mode real) dan simpan ke database.';

    public function handle(ExternalApiService $api, MonitoringMode $mode): int
    {
        if (! $mode->isReal()) {
            $this->warn('Mode aktif bukan REAL (cek MONITORING_MODE). Sinkronisasi dilewati.');

            return self::SUCCESS;
        }

        $device = Device::query()->orderBy('id')->first();
        $result = $api->syncAll(true, $device, (bool) $this->option('all'));

        $this->info('Sinkronisasi perangkat: '.($result['devices'] ? 'berhasil' : 'gagal/tidak ada'));
        $this->info("Readings perangkat disimpan: {$result['readings']}");

        if ($result['failed'] > 0) {
            $this->warn("Perangkat gagal sinkron: {$result['failed']}");
        }

        return self::SUCCESS;
    }
}