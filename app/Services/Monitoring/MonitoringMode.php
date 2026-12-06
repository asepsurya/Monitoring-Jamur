<?php

namespace App\Services\Monitoring;

use Illuminate\Http\Request;
use Throwable;

class MonitoringMode
{
    public const DEMO = 'demo';
    public const REAL = 'real';

    private const SESSION_KEY = 'monitoring_mode';

    /**
     * Resolve mode aktif.
     * Prioritas: input request (?mode=) -> session (pilihan UI) -> config default.
     * Aman dipanggil di konteks API yang tidak memiliki session.
     */
    public function current(?Request $request = null): string
    {
        if ($request !== null) {
            $requested = $request->input('mode');
            if (in_array($requested, config('monitoring.modes', [self::DEMO, self::REAL]), true)) {
                return $requested;
            }
        }

        $mode = $this->sessionMode();

        return in_array($mode, config('monitoring.modes', [self::DEMO, self::REAL]), true)
            ? $mode
            : config('monitoring.default_mode', self::DEMO);
    }

    public function isDemo(?Request $request = null): bool
    {
        return $this->current($request) === self::DEMO;
    }

    public function isReal(?Request $request = null): bool
    {
        return $this->current($request) === self::REAL;
    }

    /**
     * Simpan mode terpilih ke session (hanya relevan pada request web).
     */
    public function set(string $mode): string
    {
        if (! in_array($mode, config('monitoring.modes', [self::DEMO, self::REAL]), true)) {
            $mode = config('monitoring.default_mode', self::DEMO);
        }

        try {
            session([self::SESSION_KEY => $mode]);
        } catch (Throwable) {
            // Konteks tanpa session (mis. API) — abaikan.
        }

        return $mode;
    }

    public function label(string $mode): string
    {
        return $mode === self::REAL ? 'REAL (API)' : 'DEMO (Simulasi)';
    }

    private function sessionMode(): ?string
    {
        try {
            $mode = session(self::SESSION_KEY);

            return is_string($mode) ? $mode : null;
        } catch (Throwable) {
            return null;
        }
    }
}