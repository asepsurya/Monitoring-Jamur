<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\DeviceAlert;
use App\Services\DeviceStatusService;
use App\Services\Monitoring\DemoSimulator;
use App\Services\Monitoring\ExternalApiService;
use App\Services\Monitoring\MonitoringMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        DeviceStatusService $statusService,
        MonitoringMode $modeService,
        DemoSimulator $demo,
        ExternalApiService $api,
    ): View {
        $mode = $modeService->current();

        // Sumber data sesuai mode aktif.
        if ($mode === MonitoringMode::REAL) {
            // Tarik dari API eksternal hanya bila dikonfigurasi; jika tidak,
            // mode real cukup membaca DB (data langsung dari ESP32).
            if ($api->isConfigured()) {
                $api->syncDevices();
            }
        } else {
            $demo->tick();
        }

        $statusService->syncOfflineDevices();

        $devices = Device::query()->orderBy('id')->get();
        $selectedCode = $request->query('device');

        $activeDevice = $selectedCode
            ? $devices->firstWhere('code', $selectedCode)
            : $devices->first();

        if (! $activeDevice && $devices->isNotEmpty()) {
            $activeDevice = $devices->first();
        }

        // Tarik readings perangkat aktif dari API eksternal pada mode real.
        if ($mode === MonitoringMode::REAL && $activeDevice) {
            if ($api->isConfigured()) {
                $api->syncReadings($activeDevice, '1h');
            }
            $activeDevice->refresh();
        }

        $recentReadings = $activeDevice
            ? $activeDevice->readings()->latest('recorded_at')->limit(10)->get()
            : collect();

        $alerts = DeviceAlert::query()
            ->with('device:id,code,name')
            ->when($activeDevice, fn ($q) => $q->where('device_id', $activeDevice->id))
            ->latest('created_at')
            ->limit(10)
            ->get();

        $unresolvedAlertCount = DeviceAlert::query()
            ->where('is_resolved', false)
            ->count();

        return view('dashboard', [
            'devices' => $devices,
            'activeDevice' => $activeDevice,
            'recentReadings' => $recentReadings,
            'alerts' => $alerts,
            'unresolvedAlertCount' => $unresolvedAlertCount,
            'dataMode' => $mode,
            'dataModeLabel' => $modeService->label($mode),
        ]);
    }

    public function switchMode(Request $request, MonitoringMode $modeService): RedirectResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'string', 'in:demo,real'],
        ]);

        $mode = $modeService->set($validated['mode']);

        return back()->with('success', 'Mode data diubah ke '.strtoupper($mode).'.');
    }

    public function resolveAlert(DeviceAlert $alert): RedirectResponse
    {
        $alert->update([
            'is_resolved' => true,
            'resolved_at' => now(),
        ]);

        return back()->with('success', 'Peringatan berhasil ditandai selesai.');
    }
}