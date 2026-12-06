<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\DeviceAlert;
use App\Services\DeviceStatusService;
use App\Services\EnergyService;
use App\Services\Monitoring\DemoSimulator;
use App\Services\Monitoring\ExternalApiService;
use App\Services\Monitoring\MonitoringMode;
use App\Support\Network;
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
        EnergyService $energy,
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

        $user = $request->user();

        $devices = Device::query()
            ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->orderBy('id')
            ->get();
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

        // Energi terpakai (kWh) total & hari ini, serta energi per pembacaan (Wh).
        $totalEnergyKwh = $activeDevice ? $energy->energyKwh($activeDevice) : 0.0;
        $todayEnergyKwh = $activeDevice ? $energy->energyKwh($activeDevice, now()->startOfDay()) : 0.0;
        $energyDeltas = $activeDevice ? $energy->energyDeltas($activeDevice) : [];

        // Perangkat online & belum dimiliki, hanya dari jaringan/WiFi yang sama.
        $clientIp = $request->ip();
        $availableDevices = Device::query()
            ->whereNull('user_id')
            ->where('status_online', true)
            ->orderByDesc('last_seen_at')
            ->get()
            ->filter(fn (Device $d) => $d->isEffectivelyOnline())
            ->filter(fn (Device $d) => Network::isSameNetwork($d->last_ip, $clientIp))
            ->values();

        $alerts = DeviceAlert::query()
            ->with('device:id,code,name')
            ->when($activeDevice, fn ($q) => $q->where('device_id', $activeDevice->id))
            ->latest('created_at')
            ->limit(10)
            ->get();

        $unresolvedAlertCount = DeviceAlert::query()
            ->where('is_resolved', false)
            ->when(! $user->isAdmin(), fn ($q) => $q->whereIn('device_id', $devices->pluck('id')))
            ->count();

        return view('dashboard', [
            'devices' => $devices,
            'activeDevice' => $activeDevice,
            'recentReadings' => $recentReadings,
            'availableDevices' => $availableDevices,
            'totalEnergyKwh' => $totalEnergyKwh,
            'todayEnergyKwh' => $todayEnergyKwh,
            'energyDeltas' => $energyDeltas,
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
