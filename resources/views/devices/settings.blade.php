@extends('layouts.app')

@section('title', 'Pengaturan Perangkat & API — ' . $device->name)

@section('content')
    <div class="mb-5 flex flex-col gap-3 sm:mb-6 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('dashboard', ['device' => $device->code]) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>Kembali ke Dashboard</span>
            </a>
            <h1 class="mt-1 text-lg font-bold tracking-tight text-slate-900 dark:text-white sm:text-2xl">Pengaturan &amp; Integrasi API: {{ $device->name }}</h1>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400 sm:text-sm">
                Kode Perangkat: <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ $device->code }}</span>
                &bull; Status: <span class="font-semibold {{ $device->isEffectivelyOnline() ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">{{ $device->isEffectivelyOnline() ? 'Online' : 'Offline' }}</span>
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12 lg:gap-6">
        {{-- Settings Form --}}
        <div class="lg:col-span-7">
            <form action="{{ route('devices.update', $device) }}" method="POST" class="space-y-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">
                @csrf
                @method('PUT')

                <div>
                    <div class="flex items-center gap-2">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-950/70 dark:text-emerald-400">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </span>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white sm:text-base">Informasi Kumbung</h2>
                    </div>
                    <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Kumbung</label>
                            <input type="text" name="name" value="{{ old('name', $device->name) }}" required
                                   class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Lokasi</label>
                            <input type="text" name="location" value="{{ old('location', $device->location) }}"
                                   class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Jenis Jamur</label>
                            <input type="text" name="mushroom_type" value="{{ old('mushroom_type', $device->mushroom_type) }}"
                                   class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        </div>
                    </div>
                </div>

                <hr class="border-slate-200 dark:border-slate-800">

                <div>
                    <div class="flex items-center gap-2">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-50 text-amber-600 dark:bg-amber-950/70 dark:text-amber-400">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                            </svg>
                        </span>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white sm:text-base">Ambang Batas Otomatis (Histeresis)</h2>
                    </div>
                    <p class="mt-1.5 rounded-xl bg-slate-50 px-3 py-2 text-xs text-slate-600 dark:bg-slate-800/60 dark:text-slate-300">
                        Histeresis mencegah relay menyala-mati berulang saat nilai sensor berada di sekitar batas. Default: Suhu &ge; 50.0°C ON, &le; 49.0°C OFF &bull; RH &lt; 50.0% ON, &ge; 50.0% OFF.
                    </p>
                    <div class="mt-3 grid grid-cols-2 gap-3 sm:gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Suhu ON (&ge; °C)</label>
                            <input type="number" step="0.1" name="temp_on_threshold" value="{{ old('temp_on_threshold', $device->temp_on_threshold) }}" required
                                   class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Suhu OFF (&le; °C)</label>
                            <input type="number" step="0.1" name="temp_off_threshold" value="{{ old('temp_off_threshold', $device->temp_off_threshold) }}" required
                                   class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">RH ON (&lt; %)</label>
                            <input type="number" step="0.1" name="rh_on_threshold" value="{{ old('rh_on_threshold', $device->rh_on_threshold) }}" required
                                   class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">RH OFF (&ge; %)</label>
                            <input type="number" step="0.1" name="rh_off_threshold" value="{{ old('rh_off_threshold', $device->rh_off_threshold) }}" required
                                   class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Interval Kirim (ms)</label>
                            <input type="number" name="telemetry_interval_ms" value="{{ old('telemetry_interval_ms', $device->telemetry_interval_ms) }}" required
                                   class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Timeout Offline (dtk)</label>
                            <input type="number" name="offline_timeout_seconds" value="{{ old('offline_timeout_seconds', $device->offline_timeout_seconds) }}" required
                                   class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        </div>
                    </div>
                </div>

                <hr class="border-slate-200 dark:border-slate-800">

                <div>
                    <div class="flex items-center gap-2">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-purple-50 text-purple-600 dark:bg-purple-950/70 dark:text-purple-400">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                        </span>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white sm:text-base">Mode Kontrol &amp; Override Manual</h2>
                    </div>
                    <div class="mt-3 space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Mode Kontrol</label>
                            <select name="control_mode" id="control_mode"
                                    class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                <option value="AUTO" @selected(old('control_mode', $device->control_mode) === 'AUTO')>AUTO (Default: Suhu + Kelembapan)</option>
                                <option value="TEMP" @selected(old('control_mode', $device->control_mode) === 'TEMP')>MODE 1 — Suhu saja (Relay 1 oleh suhu)</option>
                                <option value="TEMP_TIMED" @selected(old('control_mode', $device->control_mode) === 'TEMP_TIMED')>MODE 2 — Suhu + Timer (Relay 1 → Relay 2)</option>
                                <option value="MANUAL" @selected(old('control_mode', $device->control_mode) === 'MANUAL')>MANUAL (Override langsung dari dashboard)</option>
                            </select>
                            <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                                Mode 1: suhu &ge; ON menyalakan Relay 1, &le; OFF mematikan. Mode 2: Relay 1 menyala selama durasi di bawah, lalu Relay 2 yang aktif.
                            </p>
                        </div>

                        <div id="mode2-fields" class="space-y-3 {{ old('control_mode', $device->control_mode) === 'TEMP_TIMED' ? '' : 'hidden' }}">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Durasi Relay 1 (Mode 2, detik)</label>
                                <input type="number" name="temp_relay_on_seconds" value="{{ old('temp_relay_on_seconds', $device->temp_relay_on_seconds) }}" required
                                       class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">Berlaku hanya pada Mode 2. Setelah durasi habis, Relay 1 OFF dan Relay 2 ON.</p>
                                <p class="mt-1 rounded-lg bg-slate-50 px-2.5 py-1.5 text-[11px] leading-relaxed text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                                    Perhitungan: <strong>menit = detik &divide; 60</strong>. Contoh: 60 = 1 menit, 120 = 2 menit, 200 = 3 menit 20 detik, 300 = 5 menit.
                                </p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Durasi Relay 2 (Mode 2, detik)</label>
                                <input type="number" name="temp_relay2_on_seconds" value="{{ old('temp_relay2_on_seconds', $device->temp_relay2_on_seconds) }}" required
                                       class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">Setelah Relay 1 selesai, Relay 2 menyala selama durasi ini, lalu keduanya OFF (siklus selesai).</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 rounded-xl bg-slate-50 p-4 dark:bg-slate-800/60 sm:grid-cols-2">
                            <label class="flex min-h-[36px] items-center gap-2.5 text-sm font-medium text-slate-700 dark:text-slate-200">
                                <input type="checkbox" name="manual_relay_temp" value="1" @checked(old('manual_relay_temp', $device->manual_relay_temp))
                                       class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 dark:border-slate-600 dark:bg-slate-700">
                                <span>Manual Relay Suhu (ON)</span>
                            </label>
                            <label class="flex min-h-[36px] items-center gap-2.5 text-sm font-medium text-slate-700 dark:text-slate-200">
                                <input type="checkbox" name="manual_relay_rh" value="1" @checked(old('manual_relay_rh', $device->manual_relay_rh))
                                       class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 dark:border-slate-600 dark:bg-slate-700">
                                <span>Manual Relay RH / Misting (ON)</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 sm:w-auto">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan Pengaturan</span>
                    </button>
                </div>
            </form>

            {{-- Danger Zone: Hapus Kumbung --}}
            <div class="mt-5 rounded-2xl border border-rose-200 bg-rose-50 p-4 dark:border-rose-900/60 dark:bg-rose-950/30 sm:p-6">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-rose-100 text-rose-600 dark:bg-rose-900/60 dark:text-rose-400">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </span>
                    <h2 class="text-sm font-bold text-rose-700 dark:text-rose-300 sm:text-base">Hapus Kumbung</h2>
                </div>
                <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-300/80">
                    Menghapus kumbung <span class="font-semibold">{{ $device->name }} ({{ $device->code }})</span> beserta seluruh data pembacaan &amp; peringatannya. Tindakan ini tidak dapat dibatalkan.
                </p>
                <form action="{{ route('devices.destroy', $device) }}" method="POST" class="mt-3"
                      onsubmit="return confirm('Yakin ingin menghapus kumbung {{ $device->name }}? Seluruh data pembacaan & peringatan akan dihapus permanen.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        <span>Hapus Kumbung</span>
                    </button>
                </form>
            </div>
        </div>

        {{-- API Integration & Examples --}}
        <div class="space-y-5 lg:col-span-5 lg:space-y-6">
            {{-- Token Box --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-sky-50 text-sky-600 dark:bg-sky-950/70 dark:text-sky-400">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                        </svg>
                    </span>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white sm:text-base">API Token Perangkat</h2>
                </div>
                <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">Gunakan token ini pada header <code class="rounded bg-slate-100 px-1 py-0.5 dark:bg-slate-800 dark:text-slate-200">Authorization: Bearer &lt;token&gt;</code> atau <code class="rounded bg-slate-100 px-1 py-0.5 dark:bg-slate-800 dark:text-slate-200">X-Device-Token</code>.</p>

                <div class="mt-3 flex items-center gap-2">
                    <input type="text" id="api-token-input" readonly value="{{ $device->api_token }}"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 font-mono text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    <button type="button" onclick="copyText('api-token-input', this)"
                            class="shrink-0 rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                        Salin
                    </button>
                </div>

                <form action="{{ route('devices.regenerate-token', $device) }}" method="POST" class="mt-3">
                    @csrf
                    <button type="submit" onclick="return confirm('Yakin ingin membuat token baru? Token lama akan langsung tidak berlaku.')"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-rose-600 hover:underline dark:text-rose-400">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Regenerate API Token</span>
                    </button>
                </form>
            </div>

            {{-- Endpoints & cURL --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" />
                        </svg>
                    </span>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white sm:text-base">Endpoint REST API &amp; Contoh Pengujian</h2>
                </div>

                <div class="mt-3 space-y-4 text-xs">
                    <div>
                        <p class="font-semibold text-slate-800 dark:text-slate-200">1. Kirim Telemetri (POST)</p>
                        <code class="mt-1 block overflow-x-auto rounded-lg bg-slate-900 p-2.5 font-mono text-[11px] text-emerald-300 dark:bg-slate-950">
                            {{ url('/api/v1/telemetry') }}
                        </code>
                        <textarea id="curl-telemetry" rows="7" readonly class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 p-2.5 font-mono text-[11px] text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">curl -X POST "{{ url('/api/v1/telemetry') }}" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer {{ $device->api_token }}" \
  -d '{"device_code":"{{ $device->code }}","temperature":50.4,"humidity":47.8,"relay_temp_on":true,"relay_rh_on":true,"led_on":true,"rssi":-58,"uptime":12450}'</textarea>
                        <button type="button" onclick="copyText('curl-telemetry', this)" class="mt-1 rounded-lg border border-slate-300 px-3 py-1.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                            Salin cURL Telemetri
                        </button>
                    </div>

                    <div>
                        <p class="font-semibold text-slate-800 dark:text-slate-200">2. Ambil Konfigurasi Perangkat (GET)</p>
                        <code class="mt-1 block overflow-x-auto rounded-lg bg-slate-900 p-2.5 font-mono text-[11px] text-sky-300 dark:bg-slate-950">
                            {{ url('/api/v1/devices/' . $device->code . '/config') }}
                        </code>
                        <textarea id="curl-config" rows="3" readonly class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 p-2.5 font-mono text-[11px] text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">curl -X GET "{{ url('/api/v1/devices/' . $device->code . '/config') }}" \
  -H "Authorization: Bearer {{ $device->api_token }}"</textarea>
                        <button type="button" onclick="copyText('curl-config', this)" class="mt-1 rounded-lg border border-slate-300 px-3 py-1.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                            Salin cURL Config
                        </button>
                    </div>

                    <div>
                        <p class="font-semibold text-slate-800 dark:text-slate-200">3. Snippet ESP32 (Arduino HTTPClient)</p>
                        <textarea id="esp32-code" rows="9" readonly class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 p-2.5 font-mono text-[11px] text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">HTTPClient http;
http.begin("{{ url('/api/v1/telemetry') }}");
http.addHeader("Content-Type", "application/json");
http.addHeader("Authorization", "Bearer {{ $device->api_token }}");

String payload = "{\"device_code\":\"{{ $device->code }}\",\"temperature\":" + String(temp, 1) +
                 ",\"humidity\":" + String(rh, 1) +
                 ",\"relay_temp_on\":" + (relayTemp ? "true" : "false") +
                 ",\"relay_rh_on\":" + (relayRh ? "true" : "false") +
                 ",\"led_on\":" + ((relayTemp || relayRh) ? "true" : "false") + "}";
int httpCode = http.POST(payload);
http.end();</textarea>
                        <button type="button" onclick="copyText('esp32-code', this)" class="mt-1 rounded-lg border border-slate-300 px-3 py-1.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                            Salin Kode ESP32
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function copyText(elementId, btn) {
        const el = document.getElementById(elementId);
        el.select();
        el.setSelectionRange(0, 99999);
        navigator.clipboard.writeText(el.value).then(() => {
            const original = btn.textContent;
            btn.textContent = 'Tersalin!';
            setTimeout(() => btn.textContent = original, 1500);
        });
    }

    (function () {
        const mode = document.getElementById('control_mode');
        const fields = document.getElementById('mode2-fields');
        if (!mode || !fields) return;
        const sync = () => fields.classList.toggle('hidden', mode.value !== 'TEMP_TIMED');
        mode.addEventListener('change', sync);
        sync();
    })();
</script>
@endpush
