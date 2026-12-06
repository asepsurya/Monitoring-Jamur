<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceAlert;
use App\Services\DeviceStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    public function index(Request $request, DeviceStatusService $statusService): JsonResponse
    {
        $statusService->syncOfflineDevices();

        $validated = $request->validate([
            'device_code' => ['sometimes', 'string', 'exists:devices,code'],
            'is_resolved' => ['sometimes', 'boolean'],
            'severity' => ['sometimes', 'string', 'in:info,warning,critical'],
            'limit' => ['sometimes', 'integer', 'between:1,200'],
        ]);

        $query = DeviceAlert::query()->with('device:id,code,name');

        if (isset($validated['device_code'])) {
            $query->whereHas('device', fn ($q) => $q->where('code', $validated['device_code']));
        }

        if (array_key_exists('is_resolved', $validated)) {
            $query->where('is_resolved', (bool) $validated['is_resolved']);
        }

        if (isset($validated['severity'])) {
            $query->where('severity', $validated['severity']);
        }

        $alerts = $query
            ->latest('created_at')
            ->limit((int) ($validated['limit'] ?? 50))
            ->get()
            ->map(fn (DeviceAlert $alert) => [
                'id' => $alert->id,
                'device_code' => $alert->device?->code,
                'device_name' => $alert->device?->name,
                'type' => $alert->type,
                'severity' => $alert->severity,
                'message' => $alert->message,
                'is_resolved' => $alert->is_resolved,
                'resolved_at' => $alert->resolved_at?->toIso8601String(),
                'created_at' => $alert->created_at?->toIso8601String(),
                'created_at_human' => $alert->created_at?->diffForHumans(),
            ]);

        return response()->json([
            'success' => true,
            'count' => $alerts->count(),
            'data' => $alerts,
        ]);
    }
}
