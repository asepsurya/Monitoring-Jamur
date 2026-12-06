<?php

namespace App\Services;

use App\Models\Device;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DeviceOwnershipService
{
    private const SESSION_KEY = 'claim_device_hash';

    /**
     * Simpan hash md5 perangkat (query ?ip=...) ke session agar bertahan
     * selama alur login, termasuk redirect OAuth Google.
     */
    public function rememberFromRequest(Request $request): void
    {
        $hash = $request->query('ip');

        if (is_string($hash) && trim($hash) !== '') {
            session([self::SESSION_KEY => trim($hash)]);
        }
    }

    /**
     * Setelah user berhasil login, kaitkan perangkat yang belum dimiliki
     * (user_id masih null) kepada user tersebut.
     */
    public function claimFromSession(?User $user): ?Device
    {
        if (! $user) {
            return null;
        }

        $hash = session(self::SESSION_KEY);

        if (! is_string($hash) || trim($hash) === '') {
            return null;
        }

        session()->forget(self::SESSION_KEY);

        $device = $this->resolveByHash($hash);

        if (! $device) {
            Log::info('Klaim perangkat gagal: hash tidak cocok dengan perangkat mana pun.', ['hash' => $hash]);

            return null;
        }

        if ($device->user_id === null) {
            $device->user_id = $user->id;
            $device->save();

            Log::info('Perangkat diklaim oleh user.', ['device_id' => $device->id, 'user_id' => $user->id]);
        }

        return $device;
    }

    /**
     * Cari perangkat berdasarkan hash md5 yang dihitung di sisi ESP32.
     * Mencocokkan md5(code) maupun md5(MAC) dalam format kanonik.
     */
    public function resolveByHash(string $hash): ?Device
    {
        $hash = strtolower(trim($hash));

        if ($hash === '') {
            return null;
        }

        return Device::query()->get()->first(function (Device $device) use ($hash) {
            foreach ($this->candidateHashes($device) as $candidate) {
                if (hash_equals($candidate, $hash)) {
                    return true;
                }
            }

            return false;
        });
    }

    /**
     * Daftar hash md5 kandidat untuk sebuah perangkat.
     *
     * @return array<int, string>
     */
    private function candidateHashes(Device $device): array
    {
        $candidates = [];

        if ($device->code) {
            $candidates[] = md5($device->code);
        }

        $mac = $device->mac ?: (str_starts_with((string) $device->code, 'ESP-') ? substr($device->code, 4) : null);

        if ($mac) {
            $hex = strtoupper(preg_replace('/[^0-9A-Fa-f]/', '', $mac));

            if (strlen($hex) === 12) {
                $colon = implode(':', str_split($hex, 2));
                $candidates[] = md5($colon);
                $candidates[] = md5($hex);
            }
        }

        return $candidates;
    }
}
