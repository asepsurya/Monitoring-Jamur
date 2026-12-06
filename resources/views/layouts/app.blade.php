<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'JamurSense — Monitoring Penangkaran Jamur')</title>
    <script>
        (function () {
            const saved = localStorage.getItem('theme');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (saved === 'dark' || (!saved && prefersDark)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
        };
    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="min-h-full bg-slate-50 text-slate-800 antialiased transition-colors duration-200 dark:bg-slate-950 dark:text-slate-100">
    <nav class="sticky top-0 z-30 hidden border-b border-slate-200/80 bg-white/95 backdrop-blur dark:border-slate-800 dark:bg-slate-900/95 sm:block">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-2 px-3 py-2.5 sm:px-6 sm:py-3 lg:px-8">
            <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2.5">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-sm">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c-4.97 0-9 3.582-9 8 0 1.657.895 3 2 3h14c1.105 0 2-1.343 2-3 0-4.418-4.03-8-9-8zm-2 11v5a2 2 0 104 0v-5" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <span class="block truncate text-sm font-bold tracking-tight text-slate-900 dark:text-white sm:text-base">JamurSense IoT</span>
                    <span class="hidden text-[11px] text-slate-500 dark:text-slate-400 sm:block">Sistem Pemantauan &amp; Kontrol Kumbung</span>
                </div>
            </a>

            <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                {{-- Desktop Notification Dropdown --}}
                <div class="relative" id="notif-desktop-wrapper">
                    <button type="button" id="notif-btn-desktop" aria-expanded="false" aria-label="Notifikasi Peringatan"
                            class="inline-flex h-8 items-center gap-1.5 rounded-full px-2.5 text-xs font-semibold transition sm:h-9 sm:px-3 {{ (isset($unresolvedAlertCount) && $unresolvedAlertCount > 0) ? 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-200 hover:bg-rose-100 dark:bg-rose-950/60 dark:text-rose-300 dark:ring-rose-800' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}">
                        <svg class="h-4 w-4 {{ (isset($unresolvedAlertCount) && $unresolvedAlertCount > 0) ? 'animate-pulse text-rose-600 dark:text-rose-400' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        <span id="notif-badge-desktop" class="{{ (isset($unresolvedAlertCount) && $unresolvedAlertCount > 0) ? '' : 'hidden' }}">{{ $unresolvedAlertCount ?? 0 }}</span>
                        <span class="hidden md:inline">Notifikasi</span>
                    </button>

                    <div id="notif-dropdown-desktop" class="absolute right-0 mt-2 hidden w-80 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900 sm:w-96">
                        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3 dark:border-slate-800">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">Notifikasi Peringatan</span>
                            <a href="{{ request()->routeIs('dashboard') ? '#alerts-section' : route('dashboard') . '#alerts-section' }}"
                               onclick="closeNotifPanels()"
                               class="text-[11px] font-semibold text-emerald-600 hover:underline dark:text-emerald-400">Lihat Semua</a>
                        </div>
                        <div id="notif-list-desktop" class="max-h-80 divide-y divide-slate-100 overflow-y-auto p-2 dark:divide-slate-800">
                            <p class="py-6 text-center text-xs text-slate-400">Memuat notifikasi...</p>
                        </div>
                    </div>
                </div>

                <a href="{{ route('dashboard') }}"
                   class="inline-flex h-8 items-center gap-1.5 rounded-lg px-2.5 text-xs font-medium transition sm:h-9 sm:px-3 sm:text-sm {{ request()->routeIs('dashboard') ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    <span class="hidden xs:inline sm:inline">Dashboard</span>
                </a>

                @php
                    $settingsDevice = $activeDevice
                        ?? $device
                        ?? (isset($devices) && $devices->isNotEmpty() ? $devices->first() : null)
                        ?? (Auth::check() ? Auth::user()->devices()->orderBy('id')->first() : null);
                @endphp
                @if($settingsDevice)
                    <a href="{{ route('devices.settings', $settingsDevice) }}"
                       class="inline-flex h-8 items-center gap-1.5 rounded-lg px-2.5 text-xs font-medium transition sm:h-9 sm:px-3 sm:text-sm {{ request()->routeIs('devices.settings') ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span class="sm:hidden">Atur</span>
                        <span class="hidden sm:inline">Pengaturan &amp; API</span>
                    </a>
                @endif

                @if(Auth::user()->isAdmin())
                    <a href="{{ route('admin.users') }}"
                       class="inline-flex h-8 items-center gap-1.5 rounded-lg px-2.5 text-xs font-medium transition sm:h-9 sm:px-3 sm:text-sm {{ request()->routeIs('admin.*') ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-2.13a4 4 0 11-8 0 4 4 0 018 0zm6 0a3 3 0 11-6 0" />
                        </svg>
                        <span class="hidden sm:inline">Pengguna</span>
                    </a>
                @endif

                {{-- Dark Mode Toggle --}}
                <button type="button" id="theme-toggle" aria-label="Ganti Tema Gelap/Terang"
                        class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 sm:h-9 sm:w-9">
                    <svg class="hidden h-4 w-4 text-amber-400 dark:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707m12.728 0l-.707-.707M6.343 6.343l-.707-.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    <svg class="block h-4 w-4 dark:hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                    </svg>
                </button>

                {{-- Profile --}}
                <a href="{{ route('profile.edit') }}" title="Profil"
                   class="flex h-8 w-8 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 sm:h-9 sm:w-9 {{ request()->routeIs('profile.*') ? 'ring-2 ring-emerald-500' : '' }}">
                    @if(Auth::user()->avatar)
                        <img src="{{ Auth::user()->avatar }}" alt="Avatar" class="h-full w-full object-cover">
                    @else
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    @endif
                </a>

                {{-- Logout --}}
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" title="Keluar"
                            class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:bg-rose-50 hover:text-rose-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-rose-950/50 dark:hover:text-rose-400 sm:h-9 sm:w-9">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a4 4 0 01-4 4H6a4 4 0 01-4-4V7a4 4 0 014-4h3a4 4 0 014 4v1" />
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </nav>

    <main class="mx-auto max-w-7xl px-3 pt-4 pb-24 sm:px-6 sm:py-6 lg:px-8">
        @if(session('success'))
            <div class="mb-4 flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200 sm:mb-5 sm:text-sm">
                <svg class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-200 sm:mb-5 sm:text-sm">
                <div class="flex items-center gap-2 font-semibold">
                    <svg class="h-4 w-4 shrink-0 text-rose-600 dark:text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Terdapat kesalahan input:</span>
                </div>
                <ul class="mt-1 list-disc pl-6">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    {{-- Mobile Bottom Navigation Menu --}}
    @php
        $bottomCols = $settingsDevice ? 'grid-cols-5' : 'grid-cols-4';
    @endphp
    <nav aria-label="Navigasi Mobile" class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200/90 bg-white/95 backdrop-blur dark:border-slate-800 dark:bg-slate-900/95 sm:hidden">
        <div class="mx-auto grid {{ $bottomCols }} max-w-md px-1 py-1.5">
            <a href="{{ route('dashboard') }}"
               class="flex flex-col items-center justify-center gap-0.5 rounded-xl py-1.5 text-[11px] font-medium transition {{ request()->routeIs('dashboard') ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' }}">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
                <span>Dashboard</span>
            </a>

            <a href="{{ route('profile.edit') }}"
               class="flex flex-col items-center justify-center gap-0.5 rounded-xl py-1.5 text-[11px] font-medium transition {{ request()->routeIs('profile.*') ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' }}">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
                <span>Profil</span>
            </a>

            <button type="button" id="notif-btn-mobile"
                    class="relative flex flex-col items-center justify-center gap-0.5 rounded-xl py-1.5 text-[11px] font-medium text-slate-500 transition hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">
                <div class="relative">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    <span id="notif-badge-mobile" class="{{ (isset($unresolvedAlertCount) && $unresolvedAlertCount > 0) ? '' : 'hidden' }} absolute -right-2 -top-1 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-rose-600 px-1 text-[9px] font-bold text-white">
                        {{ $unresolvedAlertCount ?? 0 }}
                    </span>
                </div>
                <span>Peringatan</span>
            </button>

            @if($settingsDevice)
                <a href="{{ route('devices.settings', $settingsDevice) }}"
                   class="flex flex-col items-center justify-center gap-0.5 rounded-xl py-1.5 text-[11px] font-medium transition {{ request()->routeIs('devices.settings') ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' }}">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>Pengaturan</span>
                </a>
            @endif

            <button type="button" id="theme-toggle-mobile" aria-label="Ganti Tema Gelap/Terang"
                    class="flex flex-col items-center justify-center gap-0.5 rounded-xl py-1.5 text-[11px] font-medium text-slate-500 transition hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">
                <svg class="hidden h-5 w-5 text-amber-400 dark:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707m12.728 0l-.707-.707M6.343 6.343l-.707-.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
                <svg class="block h-5 w-5 dark:hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                </svg>
                <span class="hidden dark:inline">Terang</span>
                <span class="inline dark:hidden">Gelap</span>
            </button>
        </div>
    </nav>

    {{-- Mobile Notification Bottom-Sheet Modal --}}
    <div id="notif-modal-mobile" class="fixed inset-0 z-50 hidden items-end justify-center bg-slate-900/60 backdrop-blur-sm sm:hidden">
        <div class="flex max-h-[75vh] w-full flex-col rounded-t-2xl border-t border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3 dark:border-slate-800">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-rose-50 text-rose-600 dark:bg-rose-950/70 dark:text-rose-400">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                    </span>
                    <span class="text-sm font-bold text-slate-900 dark:text-white">Notifikasi Peringatan</span>
                </div>
                <button type="button" onclick="closeNotifPanels()" class="flex h-8 w-8 items-center justify-center rounded-lg text-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800 dark:hover:text-slate-200">&times;</button>
            </div>
            <div id="notif-list-mobile" class="flex-1 divide-y divide-slate-100 overflow-y-auto p-3 dark:divide-slate-800">
                <p class="py-8 text-center text-xs text-slate-400">Memuat notifikasi...</p>
            </div>
            <div class="border-t border-slate-100 p-3 dark:border-slate-800">
                <a href="{{ request()->routeIs('dashboard') ? '#alerts-section' : route('dashboard') . '#alerts-section' }}"
                   onclick="closeNotifPanels()"
                   class="flex w-full items-center justify-center rounded-xl bg-slate-900 py-2.5 text-xs font-semibold text-white dark:bg-emerald-600">
                    Lihat Riwayat Lengkap
                </a>
            </div>
        </div>
    </div>

    <script>
        function toggleTheme() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            window.dispatchEvent(new CustomEvent('theme-changed', { detail: { isDark } }));
        }
        document.getElementById('theme-toggle')?.addEventListener('click', toggleTheme);
        document.getElementById('theme-toggle-mobile')?.addEventListener('click', toggleTheme);

        function closeNotifPanels() {
            document.getElementById('notif-dropdown-desktop')?.classList.add('hidden');
            document.getElementById('notif-btn-desktop')?.setAttribute('aria-expanded', 'false');
            const modal = document.getElementById('notif-modal-mobile');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        }

        function escapeNotifHtml(str) {
            return String(str ?? '').replace(/[&<>"']/g, s => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]));
        }

        async function loadNotifPanels() {
            const desktopList = document.getElementById('notif-list-desktop');
            const mobileList = document.getElementById('notif-list-mobile');
            try {
                const res = await fetch('/notifications/alerts?limit=10');
                if (!res.ok) return;
                const json = await res.json();
                const alerts = json.data || [];
                const activeCount = (typeof json.active_count === 'number') ? json.active_count : alerts.filter(a => !a.is_resolved).length;

                ['notif-badge-desktop', 'notif-badge-mobile'].forEach(id => {
                    const badge = document.getElementById(id);
                    if (!badge) return;
                    badge.textContent = activeCount;
                    badge.classList.toggle('hidden', activeCount === 0);
                });

                const html = alerts.length
                    ? alerts.map(a => `
                        <div class="rounded-xl p-2.5 transition hover:bg-slate-50 dark:hover:bg-slate-800/50">
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded px-1.5 py-0.5 text-[10px] font-bold uppercase ${a.is_resolved ? 'bg-slate-200 text-slate-600 dark:bg-slate-800 dark:text-slate-400' : (a.severity === 'critical' ? 'bg-rose-600 text-white' : 'bg-amber-600 text-white')}">
                                    ${escapeNotifHtml(a.type)}
                                </span>
                                <span class="text-[10px] text-slate-400">${escapeNotifHtml(a.created_at_human || '')}</span>
                            </div>
                            <p class="mt-1 text-xs leading-relaxed text-slate-700 dark:text-slate-200">${escapeNotifHtml(a.message)}</p>
                            <div class="mt-1 flex items-center justify-between text-[10px] text-slate-400">
                                <span>${escapeNotifHtml(a.device_name || a.device_code || '')}</span>
                                <span class="${a.is_resolved ? 'text-emerald-600 dark:text-emerald-400' : 'font-semibold text-rose-500'}">${a.is_resolved ? 'Selesai' : 'Aktif'}</span>
                            </div>
                        </div>
                    `).join('')
                    : '<p class="py-6 text-center text-xs text-slate-400">Tidak ada notifikasi peringatan.</p>';

                if (desktopList) desktopList.innerHTML = html;
                if (mobileList) mobileList.innerHTML = html;
            } catch (e) {
                const errHtml = '<p class="py-6 text-center text-xs text-rose-500">Gagal memuat notifikasi.</p>';
                if (desktopList) desktopList.innerHTML = errHtml;
                if (mobileList) mobileList.innerHTML = errHtml;
            }
        }

        document.getElementById('notif-btn-desktop')?.addEventListener('click', function (e) {
            e.stopPropagation();
            const dd = document.getElementById('notif-dropdown-desktop');
            const isHidden = dd.classList.contains('hidden');
            dd.classList.toggle('hidden', !isHidden);
            this.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
            if (isHidden) loadNotifPanels();
        });

        document.getElementById('notif-btn-mobile')?.addEventListener('click', function () {
            const modal = document.getElementById('notif-modal-mobile');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            loadNotifPanels();
        });

        document.getElementById('notif-modal-mobile')?.addEventListener('click', function (e) {
            if (e.target === this) closeNotifPanels();
        });

        document.addEventListener('click', function (e) {
            const wrapper = document.getElementById('notif-desktop-wrapper');
            if (wrapper && !wrapper.contains(e.target)) {
                document.getElementById('notif-dropdown-desktop')?.classList.add('hidden');
                document.getElementById('notif-btn-desktop')?.setAttribute('aria-expanded', 'false');
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeNotifPanels();
        });

        async function loadAvailableDevices() {
            const panel = document.getElementById('available-devices-panel');
            if (!panel) return;
            try {
                const res = await fetch('/notifications/available-devices');
                if (!res.ok) return;
                const json = await res.json();
                const devices = json.data || [];
                if (!devices.length) {
                    panel.innerHTML = '';
                    return;
                }
                const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
                panel.innerHTML = `
                    <div class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4 shadow-sm dark:border-emerald-800 dark:bg-emerald-950/30 sm:mb-6 sm:p-5">
                        <div class="mb-3 flex items-start gap-2.5">
                            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600 dark:bg-emerald-900/70 dark:text-emerald-300">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.14 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0" /></svg>
                            </span>
                            <div>
                                <h2 class="text-sm font-bold text-slate-900 dark:text-white sm:text-base">Perangkat Tersedia untuk Dihubungkan</h2>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Perangkat online yang belum terhubung ke akun mana pun. Hanya muncul bila terhubung ke WiFi yang sama. Cocokkan SSID, lalu klik Hubungkan.</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                            ${devices.map(d => `
                                <div class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                                    <div class="space-y-1.5 text-xs">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-semibold text-slate-900 dark:text-white">${escapeNotifHtml(d.name)}</span>
                                            <span class="rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-slate-500 dark:bg-slate-800 dark:text-slate-400">${escapeNotifHtml(d.code)}</span>
                                        </div>
                                        <p class="flex items-center gap-1.5 text-slate-600 dark:text-slate-300"><span class="text-slate-400">SSID:</span><span class="font-medium">${escapeNotifHtml(d.ssid || '-')}</span></p>
                                        <p class="flex items-center gap-1.5 text-slate-500 dark:text-slate-400"><span>RSSI: ${(d.rssi !== null && d.rssi !== undefined) ? d.rssi + ' dBm' : '-'}</span>${(d.speed !== null && d.speed !== undefined) ? ` &bull; ${d.speed} Mbps` : ''}</p>
                                    </div>
                                    <form action="/devices/${d.id}/claim" method="POST" class="mt-3">
                                        <input type="hidden" name="_token" value="${token}">
                                        <button type="submit" class="inline-flex min-h-[36px] w-full items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700">Hubungkan</button>
                                    </form>
                                </div>`).join('')}
                        </div>
                    </div>`;
            } catch (e) { }
        }

        loadNotifPanels();
        loadAvailableDevices();
        setInterval(loadNotifPanels, 5000);
        setInterval(loadAvailableDevices, 3000);
    </script>
    @stack('scripts')
</body>
</html>
