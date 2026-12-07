@extends('layouts.app')

@section('title', 'Dashboard Monitoring — JamurSense IoT')

@section('content')
    {{-- Header & Action Buttons --}}
    <div class="mb-4 flex flex-col gap-3 sm:mb-6 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white sm:text-2xl">Dashboard Saya</h1>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400 sm:text-sm">Pemantauan suhu, kelembapan (RH),
                aktuator, dan kesehatan kumbung secara real-time.</p>
        </div>

        <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center">
            <button type="button" id="toggle-live-btn"
                class="inline-flex min-h-[40px] items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 dark:hover:bg-emerald-900/60">
                <span id="live-dot" class="h-2 w-2 animate-ping rounded-full bg-emerald-500 dark:bg-emerald-400"></span>
                <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.14 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0" />
                </svg>
                <span id="live-label">Live: ON (3d)</span>
            </button>

            <button type="button" onclick="document.getElementById('add-device-modal').classList.remove('hidden')"
                class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-slate-800 dark:bg-emerald-600 dark:hover:bg-emerald-500">
                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Kumbung</span>
            </button>
        </div>
    </div>

    {{-- Device Selector Pills --}}
    @if($devices->isNotEmpty())
        <div class="no-scrollbar -mx-3 mb-4 flex snap-x gap-2 overflow-x-auto px-3 pb-1 sm:mx-0 sm:mb-6 sm:px-0">
            @foreach($devices as $dev)
                @php
                    $isActive = $activeDevice && $activeDevice->id === $dev->id;
                    $online = $dev->isEffectivelyOnline();
                @endphp
                <a href="{{ route('dashboard', ['device' => $dev->code]) }}"
                    class="inline-flex min-h-[44px] shrink-0 snap-start items-center gap-2.5 rounded-xl border px-3.5 py-2 text-xs font-medium transition sm:text-sm {{ $isActive ? 'border-emerald-600 bg-emerald-600 text-white shadow-sm dark:border-emerald-500 dark:bg-emerald-600' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-slate-700' }}">
                    <span class="relative flex h-2.5 w-2.5">
                        @if($online)
                            <span
                                class="absolute inline-flex h-full w-full animate-ping rounded-full {{ $isActive ? 'bg-emerald-200' : 'bg-emerald-400' }} opacity-75"></span>
                        @endif
                        <span
                            class="relative inline-flex h-2.5 w-2.5 rounded-full {{ $online ? ($isActive ? 'bg-emerald-100' : 'bg-emerald-500') : 'bg-rose-400' }}"></span>
                    </span>
                    <span class="font-semibold">{{ $dev->name }}</span>
                    <span
                        class="rounded-md px-1.5 py-0.5 font-mono text-[10px] font-semibold sm:text-[11px] {{ $isActive ? 'bg-emerald-700/80 text-emerald-50' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">
                        {{ $dev->code }}
                    </span>
                </a>
            @endforeach
        </div>
    @endif
    {{-- Available Devices (online, belum dimiliki) --}}
    <div id="available-devices-panel">
        @if(isset($availableDevices) && $availableDevices->isNotEmpty())
            <div
                class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4 shadow-sm dark:border-emerald-800 dark:bg-emerald-950/30 sm:mb-6 sm:p-5">
                <div class="mb-3 flex items-start gap-2.5">
                    <span
                        class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600 dark:bg-emerald-900/70 dark:text-emerald-300">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.14 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0" />
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white sm:text-base">Perangkat Tersedia untuk
                            Dihubungkan</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Perangkat online yang belum
                            dihubungkan ke akun mana pun. Hanya muncul bila terhubung ke WiFi yang sama. Cocokkan
                            SSID, lalu klik "Hubungkan".</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach($availableDevices as $dev)
                        <div
                            class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                            <div class="space-y-1.5 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-slate-900 dark:text-white">{{ $dev->name }}</span>
                                    <span
                                        class="rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-slate-500 dark:bg-slate-800 dark:text-slate-400">{{ $dev->code }}</span>
                                </div>
                                <p class="flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                                    <span class="text-slate-400">SSID:</span>
                                    <span class="font-medium">{{ $dev->latest_wifi_ssid ?? '-' }}</span>
                                </p>
                                <p class="flex items-center gap-1.5 text-slate-500 dark:text-slate-400">
                                    <span>RSSI: {{ $dev->latest_rssi !== null ? $dev->latest_rssi . ' dBm' : '-' }}</span>
                                    @if($dev->latest_wifi_speed !== null)
                                        <span>&bull; {{ $dev->latest_wifi_speed }} Mbps</span>
                                    @endif
                                </p>
                            </div>
                            <form action="{{ route('devices.claim', $dev) }}" method="POST" class="mt-3">
                                @csrf
                                <button type="submit"
                                    class="inline-flex min-h-[36px] w-full items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M13.828 10.172L16 12m-2.172-1.828a4 4 0 015.656 5.656l-3 3a4 4 0 01-5.656 0m2.172 1.828L8 14m2.172-1.828a4 4 0 015.656-5.656l3-3a4 4 0 010 5.656" />
                                    </svg>
                                    Hubungkan
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
    @if(!$activeDevice)
        <div
            class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center dark:border-slate-700 dark:bg-slate-900 sm:p-12">
            <div
                class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                </svg>
            </div>
            <p class="mt-3 text-base font-semibold text-slate-700 dark:text-slate-200">Belum ada perangkat kumbung terdaftar.
            </p>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Klik tombol "Tambah Kumbung" di atas untuk mendaftarkan
                ESP32 pertama Anda.</p>
        </div>
    @else
        {{-- Main KPI Cards --}}
        @php
            $isOnline = $activeDevice->isEffectivelyOnline();
            $tempVal = $isOnline ? $activeDevice->latest_temperature : null;
            $tempHigh = $isOnline && $tempVal !== null && $tempVal >= $activeDevice->temp_on_threshold;
            $tempPct = $isOnline && $tempVal !== null ? min(100, max(0, ($tempVal / 70) * 100)) : 0;

            $rhVal = $isOnline ? $activeDevice->latest_humidity : null;
            $rhLow = $isOnline && $rhVal !== null && $rhVal < $activeDevice->rh_on_threshold;
            $rhPct = $isOnline && $rhVal !== null ? min(100, max(0, $rhVal)) : 0;

            $relayTempActive = $isOnline && $activeDevice->latest_relay_temp_on;
            $relayRhActive = $isOnline && $activeDevice->latest_relay_rh_on;
            $ledActive = $isOnline && $activeDevice->latest_led_on;

            $latestPowerReading = $recentReadings->first();
            $initialWatt = 0.0;
            if ($isOnline) {
                if ($latestPowerReading && $latestPowerReading->power_watt !== null) {
                    $initialWatt = (float) $latestPowerReading->power_watt;
                } else {
                    $initialWatt = ($relayTempActive ? 60 : 0) + ($relayRhActive ? 45 : 0) + ($ledActive ? 5 : 0);
                }
            }
        @endphp
        <div class="mb-5 grid grid-cols-2 gap-3 sm:mb-6 sm:gap-4 xl:grid-cols-4">
            {{-- Temperature Card --}}
            <div
                class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5">
                <div>
                    <div class="flex items-center gap-2">
                        <span
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-950/70 dark:text-amber-400">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M14 14.76V3.5a2.5 2.5 0 00-5 0v11.26a4.5 4.5 0 105 0z" />
                            </svg>
                        </span>
                        <span
                            class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 sm:text-xs">Suhu
                            (T)</span>
                    </div>

                    <div class="mt-3 flex flex-wrap items-baseline justify-between gap-2">
                        <div class="flex items-baseline gap-1 sm:gap-1.5">
                            <span id="card-temp"
                                class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">
                                {{ $isOnline && $tempVal !== null ? number_format($tempVal, 1) : '-' }}
                            </span>
                            <span class="text-xs font-medium text-slate-500 dark:text-slate-400 sm:text-sm">°C</span>
                        </div>
                        <span id="temp-status-pill"
                            class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ !$isOnline ? 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' : ($tempHigh ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/70 dark:text-rose-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300') }}">
                            {{ !$isOnline ? 'Offline' : ($tempHigh ? 'Tinggi' : 'Normal') }}
                        </span>
                    </div>
                </div>

                <div class="mt-3">
                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                        <div id="temp-bar"
                            class="h-full rounded-full transition-all duration-500 {{ !$isOnline ? 'bg-slate-300 dark:bg-slate-700' : ($tempHigh ? 'bg-rose-500' : 'bg-amber-500') }}"
                            style="width: {{ $tempPct }}%"></div>
                    </div>
                    <p class="mt-2 text-[11px] text-slate-500 dark:text-slate-400 sm:text-xs">
                        ON &ge; {{ number_format($activeDevice->temp_on_threshold, 1) }}° &bull; OFF &le;
                        {{ number_format($activeDevice->temp_off_threshold, 1) }}°
                    </p>
                    <div class="relative mt-2 h-10 w-full">
                        <canvas id="temp-spark"></canvas>
                    </div>
                </div>
            </div>

            {{-- Humidity Card --}}
            <div
                class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5">
                <div>
                    <div class="flex items-center gap-2">
                        <span
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-950/70 dark:text-sky-400">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 3.25S6 10.25 6 14.5a6 6 0 0012 0c0-4.25-6-11.25-6-11.25z" />
                            </svg>
                        </span>
                        <span
                            class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 sm:text-xs">Kelembapan</span>
                    </div>

                    <div class="mt-3 flex flex-wrap items-baseline justify-between gap-2">
                        <div class="flex items-baseline gap-1 sm:gap-1.5">
                            <span id="card-rh"
                                class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">
                                {{ $isOnline && $rhVal !== null ? number_format($rhVal, 1) : '-' }}
                            </span>
                            <span class="text-xs font-medium text-slate-500 dark:text-slate-400 sm:text-sm">%</span>
                        </div>
                        <span id="rh-status-pill"
                            class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ !$isOnline ? 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' : ($rhLow ? 'bg-amber-100 text-amber-700 dark:bg-amber-950/70 dark:text-amber-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300') }}">
                            {{ !$isOnline ? 'Offline' : ($rhLow ? 'Kering' : 'Ideal') }}
                        </span>
                    </div>
                </div>

                <div class="mt-3">
                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                        <div id="rh-bar"
                            class="h-full rounded-full transition-all duration-500 {{ !$isOnline ? 'bg-slate-300 dark:bg-slate-700' : ($rhLow ? 'bg-amber-500' : 'bg-sky-500') }}"
                            style="width: {{ $rhPct }}%"></div>
                    </div>
                    <p class="mt-2 text-[11px] text-slate-500 dark:text-slate-400 sm:text-xs">
                        ON &lt; {{ number_format($activeDevice->rh_on_threshold, 1) }}% &bull; OFF &ge;
                        {{ number_format($activeDevice->rh_off_threshold, 1) }}%
                    </p>
                    <div class="relative mt-2 h-10 w-full">
                        <canvas id="rh-spark"></canvas>
                    </div>
                </div>
            </div>

            {{-- Actuators & LED Card --}}
            <div
                class="col-span-2 flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:col-span-1 sm:p-5">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-purple-50 text-purple-600 dark:bg-purple-950/70 dark:text-purple-400">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                        </span>
                        <span
                            class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Aktuator</span>
                    </div>
                    <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100 p-0.5 dark:border-slate-700 dark:bg-slate-800"
                        id="mode-switch">
                        <button type="button" data-mode="AUTO"
                            class="mode-seg rounded-md px-2.5 py-1 text-[10px] font-semibold transition {{ $activeDevice->control_mode === 'AUTO' ? 'bg-white text-emerald-700 shadow-sm dark:bg-slate-700 dark:text-emerald-300' : 'text-slate-500 dark:text-slate-400' }}">AUTO</button>
                        <button type="button" data-mode="MANUAL"
                            class="mode-seg rounded-md px-2.5 py-1 text-[10px] font-semibold transition {{ $activeDevice->control_mode === 'MANUAL' ? 'bg-white text-purple-700 shadow-sm dark:bg-slate-700 dark:text-purple-300' : 'text-slate-500 dark:text-slate-400' }}">MANUAL</button>
                    </div>
                </div>

                <div class="mt-3 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                            <svg class="h-3.5 w-3.5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                            </svg>
                            Relay Suhu (Kipas/Motor)
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span id="badge-relay-temp"
                                class="rounded-full px-2.5 py-0.5 font-semibold {{ $relayTempActive ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/70 dark:text-amber-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">
                                {{ $relayTempActive ? 'ON' : 'OFF' }}
                            </span>
                            <button type="button" data-relay="temp"
                                data-state="{{ $activeDevice->latest_relay_temp_on ? '0' : '1' }}"
                                class="relay-toggle inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2 py-0.5 text-[10px] font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                                <span
                                    class="relay-toggle-label">{{ $activeDevice->latest_relay_temp_on ? 'Matikan' : 'Nyalakan' }}</span>
                            </button>
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                            <svg class="h-3.5 w-3.5 text-sky-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z" />
                            </svg>
                            Relay RH (Misting)
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span id="badge-relay-rh"
                                class="rounded-full px-2.5 py-0.5 font-semibold {{ $relayRhActive ? 'bg-sky-100 text-sky-800 dark:bg-sky-950/70 dark:text-sky-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">
                                {{ $relayRhActive ? 'ON' : 'OFF' }}
                            </span>
                            <button type="button" data-relay="rh"
                                data-state="{{ $activeDevice->latest_relay_rh_on ? '0' : '1' }}"
                                class="relay-toggle inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2 py-0.5 text-[10px] font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                                <span
                                    class="relay-toggle-label">{{ $activeDevice->latest_relay_rh_on ? 'Matikan' : 'Nyalakan' }}</span>
                            </button>
                        </span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                            <svg class="h-3.5 w-3.5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                            </svg>
                            LED Indikator
                        </span>
                        <span id="badge-led"
                            class="rounded-full px-2.5 py-0.5 font-semibold {{ $ledActive ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">
                            {{ $ledActive ? 'MENYALA' : 'MATI' }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Connection & Device Info Card --}}
            <div
                class="col-span-2 flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:col-span-1 sm:p-5">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-950/70 dark:text-emerald-400">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2" />
                                </svg>
                            </span>
                            <span
                                class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Perangkat</span>
                        </div>
                        <span id="badge-online"
                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $isOnline ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300' : 'bg-rose-100 text-rose-800 dark:bg-rose-950/70 dark:text-rose-300' }}">
                            <span
                                class="h-2 w-2 rounded-full {{ $isOnline ? 'bg-emerald-600 dark:bg-emerald-400' : 'bg-rose-600 dark:bg-rose-400' }}"></span>
                            {{ $isOnline ? 'ONLINE' : 'OFFLINE' }}
                        </span>
                    </div>

                    <div
                        class="mt-3 grid grid-cols-2 gap-x-3 gap-y-2 text-xs text-slate-600 dark:text-slate-300 sm:grid-cols-1">
                        <p class="flex items-center gap-1.5 truncate">
                            <svg class="h-3.5 w-3.5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span class="truncate">{{ $activeDevice->location ?? '-' }}</span>
                        </p>
                        <p class="flex items-center gap-1.5 truncate">
                            <svg class="h-3.5 w-3.5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span id="last-seen-text"
                                class="truncate">{{ $activeDevice->last_seen_at ? $activeDevice->last_seen_at->diffForHumans() : 'Belum ada data' }}</span>
                        </p>
                        <p class="flex items-center gap-1.5">
                            <svg class="h-3.5 w-3.5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01" />
                            </svg>
                            <span>RSSI: <strong id="rssi-text"
                                    class="text-slate-800 dark:text-slate-100">{{ $isOnline && $activeDevice->latest_rssi !== null ? $activeDevice->latest_rssi . ' dBm' : '-' }}</strong></span>
                        </p>
                        <p class="flex items-center gap-1.5">
                            <svg class="h-3.5 w-3.5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.14 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0" />
                            </svg>
                            <span class="truncate">SSID: <strong id="wifi-ssid-text"
                                    class="text-slate-800 dark:text-slate-100">{{ $activeDevice->latest_wifi_ssid ?? '-' }}</strong></span>
                        </p>
                        <p class="flex items-center gap-1.5">
                            <svg class="h-3.5 w-3.5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                            <span>Kecepatan: <strong id="wifi-speed-text"
                                    class="text-slate-800 dark:text-slate-100">{{ $isOnline && $activeDevice->latest_wifi_speed !== null ? $activeDevice->latest_wifi_speed . ' Mbps' : '-' }}</strong></span>
                        </p>
                        <p class="flex items-center gap-1.5">
                            <svg class="h-3.5 w-3.5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span class="truncate">{{ $activeDevice->mushroom_type ?? '-' }}</span>
                        </p>
                    </div>
                </div>

                <div
                    class="mt-3 flex items-center justify-between gap-2 border-t border-slate-100 pt-2.5 dark:border-slate-800">
                    <a href="{{ route('devices.settings', $activeDevice) }}"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                        <span>Atur Ambang Batas &amp; API</span>
                        <span>&rarr;</span>
                    </a>
                    <form action="{{ route('devices.destroy', $activeDevice) }}" method="POST"
                        onsubmit="return confirm('Hapus kumbung {{ $activeDevice->name }} ({{ $activeDevice->code }}) beserta seluruh riwayat datanya?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" title="Hapus Kumbung"
                            class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-[11px] font-semibold text-rose-600 transition hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/50">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            <span>Hapus</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Trend Chart + Range Summary Stats --}}
        <div
            class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:mb-6 sm:p-5">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-2.5">
                    <span
                        class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white sm:text-base">Grafik Tren Suhu &amp;
                            Kelembapan</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $activeDevice->name }}
                            ({{ $activeDevice->code }}) &bull; <span id="chart-sample-count">0</span> titik data</p>
                    </div>
                </div>
                <div
                    class="grid grid-cols-3 rounded-xl border border-slate-200 bg-slate-50 p-1 dark:border-slate-700 dark:bg-slate-800 sm:inline-flex">
                    <button type="button" data-range="1h"
                        class="range-btn rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-slate-900 shadow-sm dark:bg-slate-700 dark:text-white">1
                        Jam</button>
                    <button type="button" data-range="24h"
                        class="range-btn rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">24
                        Jam</button>
                    <button type="button" data-range="7d"
                        class="range-btn rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">7
                        Hari</button>
                </div>
            </div>

            {{-- Summary Strip (Min / Avg / Max) --}}
            <div class="mb-4 grid grid-cols-2 gap-2.5 sm:grid-cols-4 sm:gap-3">
                <div class="rounded-xl bg-amber-50/70 px-3 py-2 dark:bg-amber-950/30">
                    <span
                        class="block text-[10px] font-semibold uppercase tracking-wider text-amber-700 dark:text-amber-400">Suhu
                        Min / Max</span>
                    <span id="stat-temp-minmax"
                        class="mt-0.5 block text-xs font-bold text-slate-900 dark:text-white sm:text-sm">-- / -- °C</span>
                </div>
                <div class="rounded-xl bg-amber-50/70 px-3 py-2 dark:bg-amber-950/30">
                    <span
                        class="block text-[10px] font-semibold uppercase tracking-wider text-amber-700 dark:text-amber-400">Rata-rata
                        Suhu</span>
                    <span id="stat-temp-avg" class="mt-0.5 block text-xs font-bold text-slate-900 dark:text-white sm:text-sm">--
                        °C</span>
                </div>
                <div class="rounded-xl bg-sky-50/70 px-3 py-2 dark:bg-sky-950/30">
                    <span class="block text-[10px] font-semibold uppercase tracking-wider text-sky-700 dark:text-sky-400">RH Min
                        / Max</span>
                    <span id="stat-rh-minmax"
                        class="mt-0.5 block text-xs font-bold text-slate-900 dark:text-white sm:text-sm">-- / -- %</span>
                </div>
                <div class="rounded-xl bg-sky-50/70 px-3 py-2 dark:bg-sky-950/30">
                    <span
                        class="block text-[10px] font-semibold uppercase tracking-wider text-sky-700 dark:text-sky-400">Rata-rata
                        RH</span>
                    <span id="stat-rh-avg" class="mt-0.5 block text-xs font-bold text-slate-900 dark:text-white sm:text-sm">--
                        %</span>
                </div>
            </div>

            {{-- Energy Usage Cards --}}
            <div class="mb-4 rounded-xl border border-slate-200/80 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-800/40 sm:p-4">
                <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                        <svg class="h-3.5 w-3.5 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                        Keterangan Penggunaan Energi
                    </span>
                    <span class="text-[11px] text-slate-500 dark:text-slate-400">
                        Satuan: Watt (daya sesaat) &bull; Wh / kWh (akumulasi energi)
                    </span>
                </div>
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3 sm:gap-3">
                    <div class="rounded-xl border border-indigo-200 bg-indigo-50/70 px-3 py-2.5 dark:border-indigo-900/60 dark:bg-indigo-950/30">
                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-indigo-700 dark:text-indigo-400">Daya Aktif Saat Ini</span>
                        <span class="mt-0.5 block text-lg font-bold text-slate-900 dark:text-white"><span id="energy-current-watt">{{ number_format($initialWatt, 1) }}</span> <span class="text-xs font-medium text-slate-500 dark:text-slate-400">W</span></span>
                        <span id="energy-current-status" class="mt-0.5 block text-[11px] text-slate-500 dark:text-slate-400">{{ $isOnline ? 'Beban aktuator aktif saat ini' : 'Perangkat offline (0 W)' }}</span>
                    </div>
                    <div class="rounded-xl border border-sky-200 bg-sky-50/70 px-3 py-2.5 dark:border-sky-900/60 dark:bg-sky-950/30">
                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-sky-700 dark:text-sky-400">Energi Hari Ini</span>
                        <span class="mt-0.5 block text-lg font-bold text-slate-900 dark:text-white"><span id="energy-today-kwh">{{ number_format($todayEnergyKwh, 3) }}</span> <span class="text-xs font-medium text-slate-500 dark:text-slate-400">kWh</span></span>
                        <span class="mt-0.5 block text-[11px] text-slate-500 dark:text-slate-400">Setara <span id="energy-today-wh">{{ number_format($todayEnergyKwh * 1000, 1) }}</span> Wh sejak pukul 00:00</span>
                    </div>
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 px-3 py-2.5 dark:border-emerald-900/60 dark:bg-emerald-950/30">
                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Energi Terpakai (Total)</span>
                        <span class="mt-0.5 block text-lg font-bold text-slate-900 dark:text-white"><span id="energy-total-kwh">{{ number_format($totalEnergyKwh, 3) }}</span> <span class="text-xs font-medium text-slate-500 dark:text-slate-400">kWh</span></span>
                        <span class="mt-0.5 block text-[11px] text-slate-500 dark:text-slate-400">Total <span id="energy-total-wh">{{ number_format($totalEnergyKwh * 1000, 1) }}</span> Wh dari seluruh log</span>
                    </div>
                </div>
                <p class="mt-2.5 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                    Keterangan: Penggunaan energi (Wh/kWh) dihitung dari rata-rata daya (<code class="rounded bg-slate-200/70 px-1 py-0.5 font-mono text-[10px] dark:bg-slate-700/70">power_watt</code>) antar pembacaan dikalikan durasi operasi. Saat perangkat offline, daya aktif dihentikan (0.0 W) dan angka suhu/kelembapan ditampilkan <code class="rounded bg-slate-200/70 px-1 py-0.5 font-mono text-[10px] dark:bg-slate-700/70">-</code>.
                </p>
            </div>

            <div class="relative h-52 w-full sm:h-80">
                <canvas id="telemetryChart"></canvas>
            </div>
        </div>

        {{-- Bottom Grid: Recent Readings + Alerts --}}
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2 lg:gap-6">
            {{-- Recent Readings --}}
            <div
                class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5">
                <div class="mb-3 flex items-center gap-2">
                    <svg class="h-4 w-4 text-slate-500 dark:text-slate-400" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white sm:text-base">Log Pembacaan Terbaru</h2>
                </div>
                <div class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
                    <table class="min-w-full divide-y divide-slate-200 text-xs dark:divide-slate-800">
                        <thead>
                            <tr class="text-left text-slate-500 dark:text-slate-400">
                                <th class="py-2 pr-3 font-semibold">Waktu</th>
                                <th class="py-2 px-2 font-semibold">Suhu</th>
                                <th class="py-2 px-2 font-semibold">RH</th>
                                <th class="py-2 px-2 font-semibold">Daya</th>
                                <th class="py-2 px-2 font-semibold">Energi</th>
                                <th class="py-2 px-2 font-semibold">Relay T</th>
                                <th class="py-2 px-2 font-semibold">Relay RH</th>
                                <th class="py-2 pl-2 font-semibold">LED</th>
                            </tr>
                        </thead>
                        <tbody id="readings-table-body" class="divide-y divide-slate-100 dark:divide-slate-800/70">
                            @forelse($recentReadings as $reading)
                                <tr class="reading-row cursor-pointer hover:bg-slate-50/70 dark:hover:bg-slate-800/40"
                                    data-recorded="{{ $reading->recorded_at->toIso8601String() }}"
                                    data-time="{{ $reading->recorded_at->format('d/m/Y H:i:s') }}"
                                    data-temperature="{{ number_format($reading->temperature, 1) }}"
                                    data-humidity="{{ number_format($reading->humidity, 1) }}"
                                    data-relay-temp="{{ $reading->relay_temp_on ? 'ON' : 'OFF' }}"
                                    data-relay-rh="{{ $reading->relay_rh_on ? 'ON' : 'OFF' }}"
                                    data-led="{{ $reading->led_on ? 'ON' : 'OFF' }}"
                                    data-rssi="{{ $reading->rssi !== null ? $reading->rssi . ' dBm' : '-' }}"
                                    data-uptime="{{ $reading->uptime !== null ? $reading->uptime . ' s' : '-' }}"
                                    data-power="{{ $reading->power_watt !== null ? number_format($reading->power_watt, 1) . ' W' : '-' }}"
                                    data-energy="{{ isset($energyDeltas[$reading->id]) ? number_format($energyDeltas[$reading->id], 2) . ' Wh' : '-' }}">
                                    <td class="whitespace-nowrap py-2.5 pr-3 text-slate-600 dark:text-slate-300">
                                        {{ $reading->recorded_at->format('d/m H:i:s') }}
                                    </td>
                                    <td class="whitespace-nowrap py-2.5 px-2 font-semibold text-slate-900 dark:text-white">
                                        {{ number_format($reading->temperature, 1) }}°C
                                    </td>
                                    <td class="whitespace-nowrap py-2.5 px-2 font-semibold text-slate-900 dark:text-white">
                                        {{ number_format($reading->humidity, 1) }}%
                                    </td>
                                    <td class="whitespace-nowrap py-2.5 px-2 text-slate-600 dark:text-slate-300">
                                        {{ $reading->power_watt !== null ? number_format($reading->power_watt, 1) . ' W' : '-' }}
                                    </td>
                                    <td class="whitespace-nowrap py-2.5 px-2 text-slate-600 dark:text-slate-300">
                                        {{ isset($energyDeltas[$reading->id]) ? number_format($energyDeltas[$reading->id], 2) . ' Wh' : '-' }}
                                    </td>
                                    <td class="whitespace-nowrap py-2.5 px-2">
                                        <span
                                            class="rounded px-1.5 py-0.5 font-semibold {{ $reading->relay_temp_on ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/70 dark:text-amber-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">
                                            {{ $reading->relay_temp_on ? 'ON' : 'OFF' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap py-2.5 px-2">
                                        <span
                                            class="rounded px-1.5 py-0.5 font-semibold {{ $reading->relay_rh_on ? 'bg-sky-100 text-sky-800 dark:bg-sky-950/70 dark:text-sky-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">
                                            {{ $reading->relay_rh_on ? 'ON' : 'OFF' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap py-2.5 pl-2">
                                        <span
                                            class="rounded px-1.5 py-0.5 font-semibold {{ $reading->led_on ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">
                                            {{ $reading->led_on ? 'ON' : 'OFF' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-6 text-center text-slate-400 dark:text-slate-500">Belum ada data
                                        pembacaan sensor.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Informative Charts --}}
            <div id="charts-section"
                class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5">
                <div class="mb-3 flex items-center gap-2">
                    <svg class="h-4 w-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 19V6l12-2v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-2" />
                    </svg>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white sm:text-base">Grafik Informatif</h2>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div
                        class="rounded-xl border border-slate-100 bg-slate-50/50 p-3 dark:border-slate-800 dark:bg-slate-800/30">
                        <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Distribusi Status Relay</p>
                        <div class="relative h-40 w-full">
                            <canvas id="relayChart"></canvas>
                        </div>
                    </div>
                    <div
                        class="rounded-xl border border-slate-100 bg-slate-50/50 p-3 dark:border-slate-800 dark:bg-slate-800/30">
                        <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Proporsi Status LED</p>
                        <div class="relative h-40 w-full">
                            <canvas id="ledChart"></canvas>
                        </div>
                    </div>
                </div>
                {{-- Power Info --}}
                <div
                    class="mt-4 rounded-xl border border-slate-100 bg-slate-50/50 p-3 dark:border-slate-800 dark:bg-slate-800/30">
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Estimasi Daya Aktuator</p>
                        <span id="power-offline-note" class="text-[10px] font-semibold {{ $isOnline ? 'hidden' : 'text-rose-600 dark:text-rose-400' }}">Offline (0 W)</span>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div class="rounded-lg bg-white p-2.5 text-center shadow-sm dark:bg-slate-900">
                            <p class="text-[10px] text-slate-500 dark:text-slate-400">Relay Suhu</p>
                            <p id="power-relay-temp" class="mt-0.5 text-sm font-bold text-amber-600 dark:text-amber-400">{{ $relayTempActive ? '60 W' : '0 W' }}</p>
                        </div>
                        <div class="rounded-lg bg-white p-2.5 text-center shadow-sm dark:bg-slate-900">
                            <p class="text-[10px] text-slate-500 dark:text-slate-400">Relay RH</p>
                            <p id="power-relay-rh" class="mt-0.5 text-sm font-bold text-sky-600 dark:text-sky-400">{{ $relayRhActive ? '45 W' : '0 W' }}</p>
                        </div>
                        <div class="rounded-lg bg-white p-2.5 text-center shadow-sm dark:bg-slate-900">
                            <p class="text-[10px] text-slate-500 dark:text-slate-400">LED</p>
                            <p id="power-led" class="mt-0.5 text-sm font-bold text-emerald-600 dark:text-emerald-400">{{ $ledActive ? '5 W' : '0 W' }}</p>
                        </div>
                    </div>
                    <div
                        class="mt-2.5 flex items-center justify-between rounded-lg bg-white px-3 py-2 shadow-sm dark:bg-slate-900">
                        <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Total Daya Aktif</span>
                        <span id="power-total" class="text-base font-bold text-slate-900 dark:text-white">{{ number_format($initialWatt, 1) }} W</span>
                    </div>
                    <div class="mt-2 grid grid-cols-2 gap-2 text-xs">
                        <div class="flex items-center justify-between rounded-lg bg-white px-3 py-2 shadow-sm dark:bg-slate-900">
                            <span class="text-slate-500 dark:text-slate-400">Hari Ini</span>
                            <span id="power-energy-today" class="font-bold text-sky-600 dark:text-sky-400">{{ number_format($todayEnergyKwh, 3) }} kWh</span>
                        </div>
                        <div class="flex items-center justify-between rounded-lg bg-white px-3 py-2 shadow-sm dark:bg-slate-900">
                            <span class="text-slate-500 dark:text-slate-400">Total</span>
                            <span id="power-energy-total" class="font-bold text-emerald-600 dark:text-emerald-400">{{ number_format($totalEnergyKwh, 3) }} kWh</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Detail Pembacaan --}}
    <div id="reading-detail-modal"
        class="fixed inset-0 z-50 hidden flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
        <div
            class="w-full max-w-md rounded-t-2xl bg-white p-5 shadow-xl dark:border dark:border-slate-800 dark:bg-slate-900 sm:rounded-2xl sm:p-6">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Detail Pembacaan</h3>
                <button type="button" onclick="document.getElementById('reading-detail-modal').classList.add('hidden')"
                    class="flex h-8 w-8 items-center justify-center rounded-lg text-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800 dark:hover:text-slate-200">&times;</button>
            </div>
            <div
                class="mb-4 rounded-xl border border-slate-100 bg-slate-50/50 p-3 dark:border-slate-800 dark:bg-slate-800/30">
                <p class="mb-2 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Tren
                    Sekitar Titik Ini</p>
                <div class="relative h-32 w-full">
                    <canvas id="detail-chart"></canvas>
                </div>
            </div>
            <dl class="grid grid-cols-2 gap-3 text-sm">
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/60">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Waktu
                    </dt>
                    <dd id="detail-time" class="mt-0.5 font-semibold text-slate-900 dark:text-white">-</dd>
                </div>
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/60">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Suhu
                    </dt>
                    <dd id="detail-temperature" class="mt-0.5 font-semibold text-amber-600 dark:text-amber-400">-</dd>
                </div>
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/60">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        Kelembapan</dt>
                    <dd id="detail-humidity" class="mt-0.5 font-semibold text-sky-600 dark:text-sky-400">-</dd>
                </div>
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/60">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Relay
                        Suhu</dt>
                    <dd id="detail-relay-temp" class="mt-0.5 font-semibold text-slate-900 dark:text-white">-</dd>
                </div>
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/60">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Relay
                        RH</dt>
                    <dd id="detail-relay-rh" class="mt-0.5 font-semibold text-slate-900 dark:text-white">-</dd>
                </div>
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/60">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">LED
                    </dt>
                    <dd id="detail-led" class="mt-0.5 font-semibold text-slate-900 dark:text-white">-</dd>
                </div>
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/60">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">RSSI
                    </dt>
                    <dd id="detail-rssi" class="mt-0.5 font-semibold text-slate-900 dark:text-white">-</dd>
                </div>
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/60">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Uptime
                    </dt>
                    <dd id="detail-uptime" class="mt-0.5 font-semibold text-slate-900 dark:text-white">-</dd>
                </div>
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/60">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Daya
                    </dt>
                    <dd id="detail-power" class="mt-0.5 font-semibold text-indigo-600 dark:text-indigo-400">-</dd>
                </div>
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/60">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Energi
                    </dt>
                    <dd id="detail-energy" class="mt-0.5 font-semibold text-emerald-600 dark:text-emerald-400">-</dd>
                </div>
            </dl>
            <div class="mt-4 flex justify-end">
                <button type="button" onclick="document.getElementById('reading-detail-modal').classList.add('hidden')"
                    class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:text-slate-300">Tutup</button>
            </div>
        </div>
    </div>

    {{-- Modal Add Device --}}
    <div id="add-device-modal"
        class="fixed inset-0 z-50 hidden flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
        <div
            class="w-full max-w-md rounded-t-2xl bg-white p-5 shadow-xl dark:border dark:border-slate-800 dark:bg-slate-900 sm:rounded-2xl sm:p-6">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Tambah Perangkat Kumbung Baru</h3>
                <button type="button" onclick="document.getElementById('add-device-modal').classList.add('hidden')"
                    class="flex h-8 w-8 items-center justify-center rounded-lg text-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800 dark:hover:text-slate-200">&times;</button>
            </div>
            <form action="{{ route('devices.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode Perangkat
                        (Unik)</label>
                    <input type="text" name="code" required placeholder="KUMBUNG-03"
                        class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Kumbung</label>
                    <input type="text" name="name" required placeholder="Kumbung Jamur Kuping C"
                        class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Lokasi</label>
                    <input type="text" name="location" placeholder="Blok Timur - Lembang"
                        class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Jenis Jamur</label>
                    <input type="text" name="mushroom_type" placeholder="Jamur Tiram Putih"
                        class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('add-device-modal').classList.add('hidden')"
                        class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:text-slate-300">Batal</button>
                    <button type="submit"
                        class="rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-emerald-700">Simpan
                        Perangkat</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@if($activeDevice)
    @push('scripts')
        <script>
            const deviceCode = @json($activeDevice->code);
            const deviceId = @json($activeDevice->id);
            const dataMode = @json($dataMode ?? 'demo');
            let currentRange = '1h';
            let livePolling = true;
            let chart = null;
            let relayChart = null;
            let ledChart = null;
            let tempSpark = null;
            let rhSpark = null;
            let detailChart = null;
            let latestReadings = [];

            function getChartColors() {
                const isDark = document.documentElement.classList.contains('dark');
                return {
                    text: isDark ? '#94a3b8' : '#475569',
                    grid: isDark ? 'rgba(148, 163, 184, 0.12)' : 'rgba(148, 163, 184, 0.25)',
                };
            }

            function makeAreaGradient(ctx, chartArea, rgb) {
                if (!chartArea) return `rgba(${rgb}, 0.18)`;
                const gradient = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                gradient.addColorStop(0, `rgba(${rgb}, 0.38)`);
                gradient.addColorStop(0.65, `rgba(${rgb}, 0.12)`);
                gradient.addColorStop(1, `rgba(${rgb}, 0.01)`);
                return gradient;
            }

            function initChart() {
                const ctx = document.getElementById('telemetryChart').getContext('2d');
                const colors = getChartColors();
                const isMobile = window.innerWidth < 640;

                chart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: [],
                        datasets: [
                            {
                                label: 'Suhu (°C)',
                                data: [],
                                borderColor: '#f59e0b',
                                backgroundColor: (context) => makeAreaGradient(context.chart.ctx, context.chart.chartArea, '245, 158, 11'),
                                yAxisID: 'yTemp',
                                tension: 0.45,
                                cubicInterpolationMode: 'monotone',
                                fill: 'origin',
                                borderWidth: isMobile ? 2 : 2.5,
                                pointRadius: 0,
                                pointHoverRadius: 5,
                                pointHitRadius: 12
                            },
                            {
                                label: 'Kelembapan (%)',
                                data: [],
                                borderColor: '#0ea5e9',
                                backgroundColor: (context) => makeAreaGradient(context.chart.ctx, context.chart.chartArea, '14, 165, 233'),
                                yAxisID: 'yRh',
                                tension: 0.45,
                                cubicInterpolationMode: 'monotone',
                                fill: 'origin',
                                borderWidth: isMobile ? 2 : 2.5,
                                pointRadius: 0,
                                pointHoverRadius: 5,
                                pointHitRadius: 12
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: {
                                position: isMobile ? 'bottom' : 'top',
                                labels: {
                                    color: colors.text,
                                    usePointStyle: true,
                                    boxWidth: 8,
                                    padding: isMobile ? 10 : 16,
                                    font: { size: isMobile ? 10 : 11 }
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: (context) => {
                                        const val = Number(context.parsed.y);
                                        const unit = context.dataset.yAxisID === 'yRh' ? '%' : '°C';
                                        const name = context.dataset.label.split(' ')[0];
                                        return `${name}: ${Number.isFinite(val) ? val.toFixed(1) : '-'}${unit}`;
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                ticks: {
                                    color: colors.text,
                                    maxTicksLimit: isMobile ? 4 : 8,
                                    maxRotation: 0,
                                    autoSkip: true,
                                    font: { size: isMobile ? 9 : 10 }
                                },
                                grid: { color: colors.grid }
                            },
                            yTemp: {
                                type: 'linear',
                                position: 'left',
                                grace: '10%',
                                ticks: {
                                    color: colors.text,
                                    precision: 0,
                                    font: { size: isMobile ? 9 : 10 },
                                    callback: value => `${Math.round(Number(value))}°`
                                },
                                grid: { color: colors.grid },
                                title: { display: !isMobile, text: 'Suhu (°C)', color: colors.text, font: { size: 11 } }
                            },
                            yRh: {
                                type: 'linear',
                                position: 'right',
                                min: 0,
                                max: 100,
                                ticks: {
                                    color: colors.text,
                                    precision: 0,
                                    font: { size: isMobile ? 9 : 10 },
                                    callback: value => `${Math.round(Number(value))}%`
                                },
                                grid: { drawOnChartArea: false },
                                title: { display: !isMobile, text: 'RH (%)', color: colors.text, font: { size: 11 } }
                            }
                        }
                    }
                });
            }

            function initInfoCharts() {
                const colors = getChartColors();
                const isMobile = window.innerWidth < 640;

                const relayCtx = document.getElementById('relayChart').getContext('2d');
                relayChart = new Chart(relayCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Relay T ON', 'Relay T OFF', 'Relay RH ON', 'Relay RH OFF'],
                        datasets: [{
                            data: [0, 0, 0, 0],
                            backgroundColor: ['#f59e0b', '#cbd5e1', '#0ea5e9', '#e2e8f0'],
                            borderWidth: 0,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '60%',
                        plugins: {
                            legend: {
                                position: isMobile ? 'bottom' : 'right',
                                labels: { color: colors.text, usePointStyle: true, boxWidth: 8, padding: isMobile ? 8 : 12, font: { size: isMobile ? 9 : 10 } }
                            }
                        }
                    }
                });

                const ledCtx = document.getElementById('ledChart').getContext('2d');
                ledChart = new Chart(ledCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['LED ON', 'LED OFF'],
                        datasets: [{
                            data: [0, 0],
                            backgroundColor: ['#10b981', '#cbd5e1'],
                            borderWidth: 0,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '60%',
                        plugins: {
                            legend: {
                                position: isMobile ? 'bottom' : 'right',
                                labels: { color: colors.text, usePointStyle: true, boxWidth: 8, padding: isMobile ? 8 : 12, font: { size: isMobile ? 9 : 10 } }
                            }
                        }
                    }
                });
            }

            function updateInfoCharts(readings) {
                if (!relayChart || !ledChart || !readings.length) return;
                const relayTempOn = readings.filter(r => r.relay_temp_on).length;
                const relayTempOff = readings.length - relayTempOn;
                const relayRhOn = readings.filter(r => r.relay_rh_on).length;
                const relayRhOff = readings.length - relayRhOn;
                relayChart.data.datasets[0].data = [relayTempOn, relayTempOff, relayRhOn, relayRhOff];
                relayChart.update('none');

                const ledOn = readings.filter(r => r.led_on).length;
                const ledOff = readings.length - ledOn;
                ledChart.data.datasets[0].data = [ledOn, ledOff];
                ledChart.update('none');
            }

            function sparkOptions(color) {
                return {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: false,
                    plugins: { legend: { display: false }, tooltip: { enabled: false } },
                    elements: { point: { radius: 0 } },
                    scales: {
                        x: { display: false },
                        y: { display: false, grace: '20%' }
                    },
                    layout: { padding: 0 }
                };
            }

            function initSparklines() {
                const tempCtx = document.getElementById('temp-spark').getContext('2d');
                tempSpark = new Chart(tempCtx, {
                    type: 'line',
                    data: { labels: [], datasets: [{ data: [], borderColor: '#f59e0b', backgroundColor: (context) => makeAreaGradient(context.chart.ctx, context.chart.chartArea, '245, 158, 11'), borderWidth: 1.75, fill: 'origin', tension: 0.45, cubicInterpolationMode: 'monotone', pointRadius: 0 }] },
                    options: sparkOptions('#f59e0b')
                });

                const rhCtx = document.getElementById('rh-spark').getContext('2d');
                rhSpark = new Chart(rhCtx, {
                    type: 'line',
                    data: { labels: [], datasets: [{ data: [], borderColor: '#0ea5e9', backgroundColor: (context) => makeAreaGradient(context.chart.ctx, context.chart.chartArea, '14, 165, 233'), borderWidth: 1.75, fill: 'origin', tension: 0.45, cubicInterpolationMode: 'monotone', pointRadius: 0 }] },
                    options: sparkOptions('#0ea5e9')
                });
            }

            function updateSparklines(readings) {
                if (!tempSpark || !rhSpark) return;
                const labels = readings.map(r => r.label);
                tempSpark.data.labels = labels;
                tempSpark.data.datasets[0].data = readings.map(r => Number(r.temperature));
                tempSpark.update('none');
                rhSpark.data.labels = labels;
                rhSpark.data.datasets[0].data = readings.map(r => Number(r.humidity));
                rhSpark.update('none');
            }

            function syncChartResponsive() {
                if (!chart) return;
                const isMobile = window.innerWidth < 640;
                const colors = getChartColors();
                chart.options.plugins.legend.position = isMobile ? 'bottom' : 'top';
                chart.options.plugins.legend.labels.color = colors.text;
                chart.options.plugins.legend.labels.font.size = isMobile ? 10 : 11;
                chart.options.scales.x.ticks.color = colors.text;
                chart.options.scales.x.ticks.maxTicksLimit = isMobile ? 4 : 8;
                chart.options.scales.x.ticks.font.size = isMobile ? 9 : 10;
                chart.options.scales.x.grid.color = colors.grid;
                chart.options.scales.yTemp.ticks.color = colors.text;
                chart.options.scales.yTemp.ticks.font.size = isMobile ? 9 : 10;
                chart.options.scales.yTemp.grid.color = colors.grid;
                chart.options.scales.yTemp.title.display = !isMobile;
                chart.options.scales.yTemp.title.color = colors.text;
                chart.options.scales.yRh.ticks.color = colors.text;
                chart.options.scales.yRh.ticks.font.size = isMobile ? 9 : 10;
                chart.options.scales.yRh.title.display = !isMobile;
                chart.options.scales.yRh.title.color = colors.text;
                chart.data.datasets.forEach(ds => {
                    ds.borderWidth = isMobile ? 2 : 2.5;
                    ds.pointRadius = 0;
                });
                chart.update('none');
            }

            window.addEventListener('theme-changed', syncChartResponsive);
            window.addEventListener('resize', syncChartResponsive);

            function setBadge(el, isOn, onText = 'ON', offText = 'OFF', onClass = 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300') {
                el.textContent = isOn ? onText : offText;
                el.className = 'rounded-full px-2.5 py-0.5 font-semibold ' + (isOn ? onClass : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400');
            }

            function updateSummaryStats(readings) {
                document.getElementById('chart-sample-count').textContent = readings.length;
                if (!readings.length) {
                    document.getElementById('stat-temp-minmax').textContent = '-- / -- °C';
                    document.getElementById('stat-temp-avg').textContent = '-- °C';
                    document.getElementById('stat-rh-minmax').textContent = '-- / -- %';
                    document.getElementById('stat-rh-avg').textContent = '-- %';
                    return;
                }
                const temps = readings.map(r => Number(r.temperature));
                const rhs = readings.map(r => Number(r.humidity));
                const avg = arr => (arr.reduce((a, b) => a + b, 0) / arr.length).toFixed(1);

                document.getElementById('stat-temp-minmax').textContent = `${Math.min(...temps).toFixed(1)} / ${Math.max(...temps).toFixed(1)} °C`;
                document.getElementById('stat-temp-avg').textContent = `${avg(temps)} °C`;
                document.getElementById('stat-rh-minmax').textContent = `${Math.min(...rhs).toFixed(1)} / ${Math.max(...rhs).toFixed(1)} %`;
                document.getElementById('stat-rh-avg').textContent = `${avg(rhs)} %`;
            }

            function fmtTime(iso) {
                const d = new Date(iso);
                const p = n => String(n).padStart(2, '0');
                return `${p(d.getDate())}/${p(d.getMonth() + 1)} ${p(d.getHours())}:${p(d.getMinutes())}:${p(d.getSeconds())}`;
            }

            function renderReadingsTable(readings) {
                const tbody = document.getElementById('readings-table-body');
                if (!tbody) return;
                const recent = readings.slice(-10).reverse();
                if (!recent.length) {
                    tbody.innerHTML = `<tr><td colspan="8" class="py-6 text-center text-slate-400 dark:text-slate-500">Belum ada data pembacaan sensor.</td></tr>`;
                    return;
                }
                const badge = (on, onCls) => `<span class="rounded px-1.5 py-0.5 font-semibold ${on ? onCls : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400'}">${on ? 'ON' : 'OFF'}</span>`;
                tbody.innerHTML = recent.map(r => {
                    const power = (r.power_watt !== null && r.power_watt !== undefined) ? Number(r.power_watt).toFixed(1) + ' W' : '-';
                    const energy = (r.energy_wh !== null && r.energy_wh !== undefined) ? Number(r.energy_wh).toFixed(2) + ' Wh' : '-';
                    const time = fmtTime(r.recorded_at);
                    return `<tr class="reading-row cursor-pointer hover:bg-slate-50/70 dark:hover:bg-slate-800/40"
                        data-recorded="${r.recorded_at}" data-time="${time}"
                        data-temperature="${Number(r.temperature).toFixed(1)}" data-humidity="${Number(r.humidity).toFixed(1)}"
                        data-relay-temp="${r.relay_temp_on ? 'ON' : 'OFF'}" data-relay-rh="${r.relay_rh_on ? 'ON' : 'OFF'}"
                        data-led="${r.led_on ? 'ON' : 'OFF'}"
                        data-rssi="${(r.rssi !== null && r.rssi !== undefined) ? r.rssi + ' dBm' : '-'}"
                        data-uptime="${(r.uptime !== null && r.uptime !== undefined) ? r.uptime + ' s' : '-'}"
                        data-power="${power}" data-energy="${energy}">
                        <td class="whitespace-nowrap py-2.5 pr-3 text-slate-600 dark:text-slate-300">${time}</td>
                        <td class="whitespace-nowrap py-2.5 px-2 font-semibold text-slate-900 dark:text-white">${Number(r.temperature).toFixed(1)}°C</td>
                        <td class="whitespace-nowrap py-2.5 px-2 font-semibold text-slate-900 dark:text-white">${Number(r.humidity).toFixed(1)}%</td>
                        <td class="whitespace-nowrap py-2.5 px-2 text-slate-600 dark:text-slate-300">${power}</td>
                        <td class="whitespace-nowrap py-2.5 px-2 text-slate-600 dark:text-slate-300">${energy}</td>
                        <td class="whitespace-nowrap py-2.5 px-2">${badge(r.relay_temp_on, 'bg-amber-100 text-amber-800 dark:bg-amber-950/70 dark:text-amber-300')}</td>
                        <td class="whitespace-nowrap py-2.5 px-2">${badge(r.relay_rh_on, 'bg-sky-100 text-sky-800 dark:bg-sky-950/70 dark:text-sky-300')}</td>
                        <td class="whitespace-nowrap py-2.5 pl-2">${badge(r.led_on, 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300')}</td>
                    </tr>`;
                }).join('');
            }

            async function fetchTelemetry() {
                try {
                    const res = await fetch(`/api/v1/devices/${encodeURIComponent(deviceCode)}/readings?range=${currentRange}`);
                    if (!res.ok) return;
                    const json = await res.json();
                    const { device, readings } = json.data;
                    latestReadings = readings;

                    const isOnline = Boolean(device.status_online);
                    const totalKwh = Number(device.energy_total_kwh ?? 0);
                    const todayKwh = Number(device.energy_today_kwh ?? 0);

                    document.getElementById('energy-total-kwh').textContent = totalKwh.toFixed(3);
                    document.getElementById('energy-total-wh').textContent = (totalKwh * 1000).toFixed(1);
                    document.getElementById('energy-today-kwh').textContent = todayKwh.toFixed(3);
                    document.getElementById('energy-today-wh').textContent = (todayKwh * 1000).toFixed(1);
                    document.getElementById('power-energy-total').textContent = `${totalKwh.toFixed(3)} kWh`;
                    document.getElementById('power-energy-today').textContent = `${todayKwh.toFixed(3)} kWh`;

                    renderReadingsTable(readings);

                    const temp = isOnline && device.latest_temperature !== null ? Number(device.latest_temperature) : null;
                    const rh = isOnline && device.latest_humidity !== null ? Number(device.latest_humidity) : null;

                    document.getElementById('card-temp').textContent = temp !== null ? temp.toFixed(1) : '-';
                    document.getElementById('card-rh').textContent = rh !== null ? rh.toFixed(1) : '-';
                    document.getElementById('last-seen-text').textContent = device.last_seen_human || 'Belum ada data';
                    document.getElementById('rssi-text').textContent = isOnline && device.latest_rssi !== null ? `${device.latest_rssi} dBm` : '-';
                    document.getElementById('wifi-ssid-text').textContent = device.latest_wifi_ssid || '-';
                    document.getElementById('wifi-speed-text').textContent = isOnline && device.latest_wifi_speed !== null && device.latest_wifi_speed !== undefined ? `${device.latest_wifi_speed} Mbps` : '-';

                    const tempPill = document.getElementById('temp-status-pill');
                    const tempBar = document.getElementById('temp-bar');
                    if (isOnline && temp !== null) {
                        const tempHigh = temp >= device.thresholds.temp_on;
                        tempPill.textContent = tempHigh ? 'Tinggi' : 'Normal';
                        tempPill.className = `rounded-full px-2 py-0.5 text-[10px] font-semibold ${tempHigh ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/70 dark:text-rose-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300'}`;
                        tempBar.style.width = `${Math.min(100, Math.max(0, (temp / 70) * 100))}%`;
                        tempBar.className = `h-full rounded-full transition-all duration-500 ${tempHigh ? 'bg-rose-500' : 'bg-amber-500'}`;
                    } else {
                        tempPill.textContent = 'Offline';
                        tempPill.className = 'rounded-full px-2 py-0.5 text-[10px] font-semibold bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400';
                        tempBar.style.width = '0%';
                        tempBar.className = 'h-full rounded-full transition-all duration-500 bg-slate-300 dark:bg-slate-700';
                    }

                    const rhPill = document.getElementById('rh-status-pill');
                    const rhBar = document.getElementById('rh-bar');
                    if (isOnline && rh !== null) {
                        const rhLow = rh < device.thresholds.rh_on;
                        rhPill.textContent = rhLow ? 'Kering' : 'Ideal';
                        rhPill.className = `rounded-full px-2 py-0.5 text-[10px] font-semibold ${rhLow ? 'bg-amber-100 text-amber-700 dark:bg-amber-950/70 dark:text-amber-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300'}`;
                        rhBar.style.width = `${Math.min(100, Math.max(0, rh))}%`;
                        rhBar.className = `h-full rounded-full transition-all duration-500 ${rhLow ? 'bg-amber-500' : 'bg-sky-500'}`;
                    } else {
                        rhPill.textContent = 'Offline';
                        rhPill.className = 'rounded-full px-2 py-0.5 text-[10px] font-semibold bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400';
                        rhBar.style.width = '0%';
                        rhBar.className = 'h-full rounded-full transition-all duration-500 bg-slate-300 dark:bg-slate-700';
                    }

                    updateSummaryStats(readings);
                    updateInfoCharts(readings);
                    updateSparklines(readings);

                    setBadge(document.getElementById('badge-relay-temp'), isOnline && device.latest_relay_temp_on, 'ON', 'OFF', 'bg-amber-100 text-amber-800 dark:bg-amber-950/70 dark:text-amber-300');
                    setBadge(document.getElementById('badge-relay-rh'), isOnline && device.latest_relay_rh_on, 'ON', 'OFF', 'bg-sky-100 text-sky-800 dark:bg-sky-950/70 dark:text-sky-300');
                    setBadge(document.getElementById('badge-led'), isOnline && device.latest_led_on, 'MENYALA', 'MATI');

                    document.querySelectorAll('.relay-toggle').forEach(btn => {
                        const isOn = btn.dataset.relay === 'temp' ? device.latest_relay_temp_on : device.latest_relay_rh_on;
                        btn.dataset.state = isOn ? '0' : '1';
                        btn.querySelector('.relay-toggle-label').textContent = isOn ? 'Matikan' : 'Nyalakan';
                    });

                    const isManual = device.control_mode === 'MANUAL';
                    document.querySelectorAll('.mode-seg').forEach(seg => {
                        const active = seg.dataset.mode === device.control_mode;
                        seg.className = `mode-seg rounded-md px-2.5 py-1 text-[10px] font-semibold transition ${active ? (seg.dataset.mode === 'MANUAL' ? 'bg-white text-purple-700 shadow-sm dark:bg-slate-700 dark:text-purple-300' : 'bg-white text-emerald-700 shadow-sm dark:bg-slate-700 dark:text-emerald-300') : 'text-slate-500 dark:text-slate-400'}`;
                    });

                    const onlineBadge = document.getElementById('badge-online');
                    onlineBadge.innerHTML = `<span class="h-2 w-2 rounded-full ${isOnline ? 'bg-emerald-600 dark:bg-emerald-400' : 'bg-rose-600 dark:bg-rose-400'}"></span> ${isOnline ? 'ONLINE' : 'OFFLINE'}`;
                    onlineBadge.className = `inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold ${isOnline ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300' : 'bg-rose-100 text-rose-800 dark:bg-rose-950/70 dark:text-rose-300'}`;

                    const WATTS = { relayTemp: 60, relayRh: 45, led: 5 };
                    const relayTempOn = (isOnline && device.latest_relay_temp_on) ? WATTS.relayTemp : 0;
                    const relayRhOn = (isOnline && device.latest_relay_rh_on) ? WATTS.relayRh : 0;
                    const ledOn = (isOnline && device.latest_led_on) ? WATTS.led : 0;
                    document.getElementById('power-relay-temp').textContent = `${relayTempOn} W`;
                    document.getElementById('power-relay-rh').textContent = `${relayRhOn} W`;
                    document.getElementById('power-led').textContent = `${ledOn} W`;
                    const lastReading = readings.length ? readings[readings.length - 1] : null;
                    const realPower = isOnline
                        ? (lastReading && lastReading.power_watt !== null && lastReading.power_watt !== undefined
                            ? Number(lastReading.power_watt)
                            : (relayTempOn + relayRhOn + ledOn))
                        : 0.0;
                    document.getElementById('power-total').textContent = `${realPower.toFixed(1)} W`;
                    document.getElementById('energy-current-watt').textContent = realPower.toFixed(1);
                    document.getElementById('energy-current-status').textContent = isOnline ? 'Beban aktuator aktif saat ini' : 'Perangkat offline (0 W)';
                    document.getElementById('power-offline-note').className = `text-[10px] font-semibold ${isOnline ? 'hidden' : 'text-rose-600 dark:text-rose-400'}`;

                    chart.data.labels = readings.map(r => r.label);
                    chart.data.datasets[0].data = readings.map(r => Number(Number(r.temperature).toFixed(1)));
                    chart.data.datasets[1].data = readings.map(r => Number(Number(r.humidity).toFixed(1)));
                    chart.update('none');
                } catch (err) {
                    console.error('Gagal mengambil data telemetri:', err);
                }
            }

            document.querySelectorAll('.range-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    currentRange = btn.dataset.range;
                    document.querySelectorAll('.range-btn').forEach(b => {
                        b.className = 'range-btn rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white';
                    });
                    btn.className = 'range-btn rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-slate-900 shadow-sm dark:bg-slate-700 dark:text-white';
                    fetchTelemetry();
                });
            });

            document.getElementById('toggle-live-btn').addEventListener('click', () => {
                livePolling = !livePolling;
                const dot = document.getElementById('live-dot');
                const label = document.getElementById('live-label');
                if (livePolling) {
                    dot.classList.remove('hidden');
                    label.textContent = 'Live: ON (3d)';
                    fetchTelemetry();
                } else {
                    dot.classList.add('hidden');
                    label.textContent = 'Live: PAUSED';
                }
            });

            document.querySelectorAll('.relay-toggle').forEach(btn => {
                btn.addEventListener('click', async () => {
                    const relay = btn.dataset.relay;
                    const state = btn.dataset.state === '1';
                    const original = btn.querySelector('.relay-toggle-label').textContent;
                    btn.disabled = true;
                    btn.querySelector('.relay-toggle-label').textContent = '...';
                    try {
                        const res = await fetch(`/devices/${encodeURIComponent(deviceId)}/relay`, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                            body: JSON.stringify({ relay, state }),
                        });
                        if (!res.ok) throw new Error('Gagal');
                        await fetchTelemetry();
                    } catch (err) {
                        btn.querySelector('.relay-toggle-label').textContent = original;
                        console.error('Gagal mengubah relay:', err);
                    } finally {
                        btn.disabled = false;
                    }
                });
            });

            document.querySelectorAll('.mode-seg').forEach(seg => {
                seg.addEventListener('click', async () => {
                    const nextMode = seg.dataset.mode;
                    document.querySelectorAll('.mode-seg').forEach(s => s.disabled = true);
                    try {
                        const res = await fetch(`/devices/${encodeURIComponent(deviceId)}/mode`, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                            body: JSON.stringify({ mode: nextMode }),
                        });
                        if (!res.ok) throw new Error('Gagal');
                        await fetchTelemetry();
                    } catch (err) {
                        console.error('Gagal mengubah mode:', err);
                    } finally {
                        document.querySelectorAll('.mode-seg').forEach(s => s.disabled = false);
                    }
                });
            });

            function renderDetailChart(selectedRecorded) {
                const ctx = document.getElementById('detail-chart').getContext('2d');
                const colors = getChartColors();
                const labels = latestReadings.map(r => r.label);
                const selectedIndex = latestReadings.findIndex(r => r.recorded_at === selectedRecorded);

                const tempPoints = latestReadings.map((r, i) => ({
                    x: i,
                    y: Number(r.temperature),
                    radius: i === selectedIndex ? 4 : 0,
                    backgroundColor: i === selectedIndex ? '#f59e0b' : 'transparent',
                }));
                const rhPoints = latestReadings.map((r, i) => ({
                    x: i,
                    y: Number(r.humidity),
                    radius: i === selectedIndex ? 4 : 0,
                    backgroundColor: i === selectedIndex ? '#0ea5e9' : 'transparent',
                }));

                if (detailChart) detailChart.destroy();
                detailChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels,
                        datasets: [
                            { label: 'Suhu (°C)', data: tempPoints, borderColor: '#f59e0b', backgroundColor: (context) => makeAreaGradient(context.chart.ctx, context.chart.chartArea, '245, 158, 11'), borderWidth: 2, tension: 0.45, cubicInterpolationMode: 'monotone', fill: 'origin', pointRadius: 0 },
                            { label: 'RH (%)', data: rhPoints, borderColor: '#0ea5e9', backgroundColor: (context) => makeAreaGradient(context.chart.ctx, context.chart.chartArea, '14, 165, 233'), borderWidth: 2, tension: 0.45, cubicInterpolationMode: 'monotone', fill: 'origin', pointRadius: 0, yAxisID: 'y1' },
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: { legend: { display: true, position: 'bottom', labels: { color: colors.text, usePointStyle: true, boxWidth: 8, font: { size: 9 } } } },
                        scales: {
                            x: { ticks: { color: colors.text, maxTicksLimit: 5, font: { size: 8 } }, grid: { color: colors.grid } },
                            y: { position: 'left', grace: '10%', ticks: { color: '#f59e0b', precision: 0, font: { size: 8 }, callback: value => `${Math.round(Number(value))}°` }, grid: { color: colors.grid }, title: { display: true, text: '°C', color: '#f59e0b', font: { size: 8 } } },
                            y1: { position: 'right', min: 0, max: 100, ticks: { color: '#0ea5e9', precision: 0, font: { size: 8 }, callback: value => `${Math.round(Number(value))}%` }, grid: { drawOnChartArea: false }, title: { display: true, text: '%', color: '#0ea5e9', font: { size: 8 } } }
                        }
                    }
                });
            }

            document.getElementById('readings-table-body').addEventListener('click', (e) => {
                const row = e.target.closest('.reading-row');
                if (!row) return;
                const set = (id, val) => document.getElementById(id).textContent = val || '-';
                set('detail-time', row.dataset.time);
                set('detail-temperature', row.dataset.temperature);
                set('detail-humidity', row.dataset.humidity);
                set('detail-relay-temp', row.dataset.relayTemp);
                set('detail-relay-rh', row.dataset.relayRh);
                set('detail-led', row.dataset.led);
                set('detail-rssi', row.dataset.rssi);
                set('detail-uptime', row.dataset.uptime);
                set('detail-power', row.dataset.power);
                set('detail-energy', row.dataset.energy);
                renderDetailChart(row.dataset.recorded);
                document.getElementById('reading-detail-modal').classList.remove('hidden');
            });

            initChart();
            initInfoCharts();
            initSparklines();
            fetchTelemetry();
            setInterval(() => {
                if (livePolling) fetchTelemetry();
            }, 3000);
        </script>
    @endpush
@endif