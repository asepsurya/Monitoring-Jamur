<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Device;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DeviceSettingController extends Controller
{
    /**
     * Pastikan user berhak mengakses perangkat (admin boleh semua).
     */
    private function authorizeDevice(Device $device): void
    {
        $user = request()->user();
        abort_unless($user->isAdmin() || $device->user_id === $user->id, 403);
    }

    public function edit(Device $device): View
    {
        $this->authorizeDevice($device);

        $devices = Device::query()
            ->when(! request()->user()->isAdmin(), fn ($q) => $q->where('user_id', request()->user()->id))
            ->orderBy('id')->get();

        return view('devices.settings', [
            'device' => $device,
            'devices' => $devices,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64', 'alpha_dash'],
            'name' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'mushroom_type' => ['nullable', 'string', 'max:255'],
        ]);

        $code = strtoupper($validated['code']);

        // Jika kode perangkat sudah ada, jangan buat baru — buka pengaturannya.
        $existing = Device::query()->where('code', $code)->first();
        if ($existing) {
            $this->authorizeDevice($existing);

            return redirect()
                ->route('devices.settings', $existing)
                ->with('success', "Perangkat {$existing->name} ({$code}) sudah terdaftar. Halaman pengaturan dibuka.");
        }

        $device = Device::create([
            ...$validated,
            'code' => $code,
            'user_id' => $request->user()->id,
            'api_token' => Device::generateApiToken(),
        ]);

        return redirect()
            ->route('devices.settings', $device)
            ->with('success', "Perangkat {$device->name} ({$device->code}) berhasil ditambahkan.");
    }

    public function update(Request $request, Device $device): RedirectResponse
    {
        $this->authorizeDevice($device);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'mushroom_type' => ['nullable', 'string', 'max:255'],
            'temp_on_threshold' => ['required', 'numeric', 'between:0,100'],
            'temp_off_threshold' => ['required', 'numeric', 'between:0,100', 'lte:temp_on_threshold'],
            'rh_on_threshold' => ['required', 'numeric', 'between:0,100'],
            'rh_off_threshold' => ['required', 'numeric', 'between:0,100', 'gte:rh_on_threshold'],
            'telemetry_interval_ms' => ['required', 'integer', 'between:500,3600000'],
            'offline_timeout_seconds' => ['required', 'integer', 'between:10,86400'],
            'temp_relay_on_seconds' => ['required', 'integer', 'between:10,86400'],
            'temp_relay2_on_seconds' => ['required', 'integer', 'between:10,86400'],
            'control_mode' => ['required', 'string', Rule::in([
                Device::MODE_AUTO,
                Device::MODE_MANUAL,
                Device::MODE_TEMP,
                Device::MODE_TEMP_TIMED,
            ])],
            'manual_relay_temp' => ['sometimes', 'boolean'],
            'manual_relay_rh' => ['sometimes', 'boolean'],
        ], [
            'temp_off_threshold.lte' => 'Batas suhu OFF harus <= batas suhu ON.',
            'rh_off_threshold.gte' => 'Batas kelembapan OFF harus >= batas kelembapan ON.',
        ]);

        $isManual = $validated['control_mode'] === Device::MODE_MANUAL;

        $device->update([
            ...$validated,
            'manual_relay_temp' => $isManual && $request->boolean('manual_relay_temp'),
            'manual_relay_rh' => $isManual && $request->boolean('manual_relay_rh'),
        ]);

        return redirect()
            ->route('devices.settings', $device)
            ->with('success', 'Pengaturan perangkat & ambang batas berhasil disimpan.');
    }

    public function regenerateToken(Device $device): RedirectResponse
    {
        $this->authorizeDevice($device);

        $device->update([
            'api_token' => Device::generateApiToken(),
        ]);

        return redirect()
            ->route('devices.settings', $device)
            ->with('success', 'API Token baru berhasil dibuat. Perbarui token pada firmware ESP32 Anda.');
    }

    /**
     * Klaim perangkat yang online & belum dimiliki ke akun user yang sedang login.
     * Dipakai saat user memilih perangkat dari daftar "Perangkat Tersedia".
     */
    public function claim(Device $device): RedirectResponse
    {
        $user = request()->user();

        if ($device->user_id !== null && $device->user_id !== $user->id) {
            return back()->with('error', 'Perangkat sudah dihubungkan ke akun lain.');
        }

        if ($device->user_id === null) {
            $device->user_id = $user->id;
            $device->save();

            return back()->with('success', "Perangkat {$device->name} berhasil dihubungkan ke akun Anda.");
        }

        return back()->with('success', "Perangkat {$device->name} sudah terhubung ke akun Anda.");
    }

    /**
     * Nyalakan/matikan salah satu relay secara manual dari dashboard.
     * Otomatis mengubah mode kontrol ke MANUAL agar perangkat mengikuti override.
     */
    public function updateRelay(Request $request, Device $device): RedirectResponse|JsonResponse
    {
        $this->authorizeDevice($device);

        $validated = $request->validate([
            'relay' => ['required', Rule::in(['temp', 'rh'])],
            'state' => ['required', 'boolean'],
        ]);

        $device->control_mode = Device::MODE_MANUAL;

        if ($validated['relay'] === 'temp') {
            $device->manual_relay_temp = (bool) $validated['state'];
            $device->latest_relay_temp_on = (bool) $validated['state'];
        } else {
            $device->manual_relay_rh = (bool) $validated['state'];
            $device->latest_relay_rh_on = (bool) $validated['state'];
        }

        $device->latest_led_on = $device->manual_relay_temp || $device->manual_relay_rh;

        $device->save();

        $label = $validated['relay'] === 'temp' ? 'Relay Suhu' : 'Relay RH';
        $status = $validated['state'] ? 'ON' : 'OFF';
        $message = "{$label} manual diatur ke {$status}. Mode kontrol: MANUAL.";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'control_mode' => $device->control_mode,
                    'manual_relay_temp' => $device->manual_relay_temp,
                    'manual_relay_rh' => $device->manual_relay_rh,
                ],
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Kembalikan perangkat ke mode AUTO (histeresis) atau set ke MANUAL.
     */
    public function setMode(Request $request, Device $device): RedirectResponse|JsonResponse
    {
        $this->authorizeDevice($device);

        $validated = $request->validate([
            'mode' => ['required', Rule::in([
                Device::MODE_AUTO,
                Device::MODE_MANUAL,
                Device::MODE_TEMP,
                Device::MODE_TEMP_TIMED,
            ])],
        ]);

        $device->control_mode = $validated['mode'];
        $device->save();

        $message = 'Mode kontrol perangkat diubah ke '.$validated['mode'].'.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'control_mode' => $device->control_mode,
                    'manual_relay_temp' => $device->manual_relay_temp,
                    'manual_relay_rh' => $device->manual_relay_rh,
                ],
            ]);
        }

        return back()->with('success', $message);
    }

    public function destroy(Device $device): RedirectResponse
    {
        $this->authorizeDevice($device);

        $name = $device->name;
        $code = $device->code;

        $device->delete();

        return redirect()
            ->route('dashboard')
            ->with('success', "Perangkat {$name} ({$code}) beserta seluruh data pembacaan & peringatannya berhasil dihapus.");
    }
}
