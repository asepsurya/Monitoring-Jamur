<?php

namespace App\Console\Commands;

use App\Services\DeviceStatusService;
use Illuminate\Console\Command;

class CheckOfflineDevices extends Command
{
    protected $signature = 'devices:check-offline';

    protected $description = 'Tandai perangkat kumbung jamur sebagai offline jika tidak mengirim data melewati batas waktu.';

    public function handle(DeviceStatusService $statusService): int
    {
        $count = $statusService->syncOfflineDevices();

        $this->info("Selesai memeriksa perangkat. {$count} perangkat ditandai offline.");

        return self::SUCCESS;
    }
}
