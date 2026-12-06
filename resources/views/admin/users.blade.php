@extends('layouts.app')

@section('title', 'Manajemen Pengguna — JamurSense IoT')

@section('content')
    <div class="mb-5 flex flex-col gap-1 sm:mb-6">
        <h1 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white sm:text-2xl">Manajemen Pengguna</h1>
        <p class="text-xs text-slate-500 dark:text-slate-400 sm:text-sm">Daftar pengguna dan kumbung yang mereka miliki.</p>
    </div>

    <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Pengguna</p>
            <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ $users->count() }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Kumbung</p>
            <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ $totalDevices }}</p>
        </div>
        <div class="col-span-2 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:col-span-1">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Administrator</p>
            <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ $users->where('is_admin', true)->count() }}</p>
        </div>
    </div>

    <div class="space-y-3">
        @foreach($users as $user)
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex min-w-0 items-center gap-3">
                        @if($user->avatar)
                            <img src="{{ $user->avatar }}" alt="Avatar" class="h-10 w-10 shrink-0 rounded-full border border-slate-200 dark:border-slate-700">
                        @else
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-300">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                            </span>
                        @endif
                        <div class="min-w-0">
                            <p class="flex items-center gap-2 truncate text-sm font-semibold text-slate-900 dark:text-white">
                                {{ $user->name }}
                                @if($user->is_admin)
                                    <span class="rounded-full bg-purple-100 px-2 py-0.5 text-[10px] font-bold uppercase text-purple-700 dark:bg-purple-950/70 dark:text-purple-300">Admin</span>
                                @endif
                            </p>
                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $user->email }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300">
                            {{ $user->devices_count }} kumbung
                        </span>
                    </div>
                </div>

                @if($user->devices->isNotEmpty())
                    <div class="mt-3 flex flex-wrap gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                        @foreach($user->devices as $dev)
                            <div class="inline-flex items-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                                <a href="{{ route('devices.settings', $dev) }}"
                                   class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-medium text-slate-700 transition hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-700">
                                    <span class="h-2 w-2 rounded-full {{ $dev->status_online ? 'bg-emerald-500' : 'bg-rose-400' }}"></span>
                                    <span class="font-semibold">{{ $dev->name }}</span>
                                    <span class="font-mono text-[10px] text-slate-400">{{ $dev->code }}</span>
                                </a>
                                <form action="{{ route('admin.devices.unlink', $dev) }}" method="POST"
                                      onsubmit="return confirm('Lepas kepemilikan perangkat {{ $dev->name }}? Perangkat akan kembali muncul di daftar Perangkat Tersedia.')">
                                    @csrf
                                    <button type="submit" title="Lepas kepemilikan"
                                            class="inline-flex items-center gap-1 border-l border-slate-200 px-2 py-1 text-[10px] font-semibold text-rose-600 transition hover:bg-rose-50 dark:border-slate-600 dark:text-rose-400 dark:hover:bg-rose-950/40">
                                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                        Unlink
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="mt-3 border-t border-slate-100 pt-3 text-[11px] text-slate-400 dark:border-slate-800 dark:text-slate-500">Belum memiliki kumbung.</p>
                @endif
            </div>
        @endforeach
    </div>
@endsection