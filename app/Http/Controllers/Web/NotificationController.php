<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\DeviceAlert;
use App\Services\DeviceStatusService;
use App\Support\Network;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Notifikasi peringatan real-time, difilter per user.
     * User biasa hanya melihat perangkat miliknya; admin melihat semua.
     */
    public function alerts(Request $request, DeviceStatusService $statusService): JsonResponse
    {
        $statusService->syncOfflineDevices();

        $user = $request->user();
        $isAdmin = $user->isAdmin();

        $alerts = DeviceAlert::query()
            ->with('device:id,code,name')
            ->when(! $isAdmin, fn ($q) => $q->whereHas('device', fn ($d) => $d->where('user_id', $user->id)))
            ->latest('created_at')
            ->limit((int) ($request->query('limit', 10)))
            ->get()
            ->map(fn (DeviceAlert $alert) => [
                'id' => $alert->id,
                'device_code' => $alert->device?->code,
                'device_name' => $alert->device?->name,
                'type' => $alert->type,
                'severity' => $alert->severity,
                'message' => $alert->message,
                'is_resolved' => $alert->is_resolved,
                'created_at_human' => $alert->created_at?->diffForHumans(),
            ]);

        $activeCount = DeviceAlert::query()
            ->where('is_resolved', false)
            ->when(! $isAdmin, fn ($q) => $q->whereHas('device', fn ($d) => $d->where('user_id', $user->id)))
            ->count();

        return response()->json([
            'success' => true,
            'active_count' => $activeCount,
            'count' => $alerts->count(),
            'data' => $alerts,
        ]);
    }

    /**
     * Daftar perangkat online yang belum dimiliki (bisa diklaim user).
     * Hanya ditampilkan bila perangkat berada di jaringan/WiFi yang sama
     * dengan user (IP sama atau satu subnet /24).
     */
    public function availableDevices(Request $request): JsonResponse
    {
        $clientIp = $request->ip();

        $devices = Device::query()
            ->whereNull('user_id')
            ->where('status_online', true)
            ->orderByDesc('last_seen_at')
            ->get()
            ->filter(fn (Device $device) => $device->isEffectivelyOnline())
            ->filter(fn (Device $device) => Network::isSameNetwork($device->last_ip, $clientIp))
            ->values()
            ->map(fn (Device $device) => [
                'id' => $device->id,
                'name' => $device->name,
                'code' => $device->code,
                'ssid' => $device->latest_wifi_ssid,
                'rssi' => $device->latest_rssi,
                'speed' => $device->latest_wifi_speed,
            ]);

        return response()->json([
            'success' => true,
            'count' => $devices->count(),
            'data' => $devices,
        ]);
    }
}
