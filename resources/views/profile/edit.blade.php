@extends('layouts.app')

@section('title', 'Profil Akun — JamurSense IoT')

@section('content')
    <div class="mb-5">
        <h1 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white sm:text-2xl">Profil Akun</h1>
        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400 sm:text-sm">Kelola informasi akun, kata sandi, dan preferensi Anda.</p>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2 lg:gap-6">
        {{-- Profil --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white sm:text-base">Informasi Profil</h2>
            <form action="{{ route('profile.update') }}" method="POST" class="mt-4 space-y-4">
                @csrf
                @method('PATCH')
                <div>
                    <label for="name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required
                           class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                </div>
                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required
                           class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @if($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                        <p class="mt-1 text-[11px] text-amber-600 dark:text-amber-400">Email belum terverifikasi.</p>
                    @endif
                </div>
                <div class="flex items-center gap-3">
                    @if($user->avatar)
                        <img src="{{ $user->avatar }}" alt="Avatar" class="h-10 w-10 rounded-full border border-slate-200 dark:border-slate-700">
                    @endif
                    @if($user->google_id)
                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300">Akun Google</span>
                    @endif
                </div>
                <button type="submit"
                        class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                    Simpan Perubahan
                </button>
            </form>
        </div>

        {{-- Kata Sandi --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white sm:text-base">Ubah Kata Sandi</h2>
            <form action="{{ route('profile.password.update') }}" method="POST" class="mt-4 space-y-4">
                @csrf
                @method('PUT')
                @if($user->password)
                    <div>
                        <label for="current_password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Kata Sandi Saat Ini</label>
                        <input type="password" id="current_password" name="current_password" required
                               class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    </div>
                @endif
                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Kata Sandi Baru</label>
                    <input type="password" id="password" name="password" required
                           class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                </div>
                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Konfirmasi Kata Sandi Baru</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required
                           class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                </div>
                <button type="submit"
                        class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800 dark:bg-emerald-600 dark:hover:bg-emerald-500">
                    Ubah Kata Sandi
                </button>
            </form>
        </div>

        {{-- Keluar --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6 lg:col-span-2">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white sm:text-base">Keluar dari Akun</h2>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Anda akan keluar dari sesi ini dan perlu masuk kembali.</p>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-600">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a4 4 0 01-4 4H6a4 4 0 01-4-4V7a4 4 0 014-4h3a4 4 0 014 4v1" />
                        </svg>
                        Keluar
                    </button>
                </form>
            </div>
        </div>

        {{-- Hapus Akun --}}
        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 dark:border-rose-900/60 dark:bg-rose-950/30 sm:p-6 lg:col-span-2">
            <h2 class="text-sm font-bold text-rose-700 dark:text-rose-300 sm:text-base">Hapus Akun</h2>
            <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-300/80">Menghapus akun akan menghapus seluruh data Anda secara permanen.</p>
            <form action="{{ route('profile.destroy') }}" method="POST" class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-end"
                  onsubmit="return confirm('Yakin ingin menghapus akun Anda secara permanen?');">
                @csrf
                @method('DELETE')
                @if($user->password)
                    <div class="flex-1">
                        <label for="delete_password" class="block text-xs font-semibold text-rose-700 dark:text-rose-300">Konfirmasi Kata Sandi</label>
                        <input type="password" id="delete_password" name="password" required
                               class="mt-1 w-full rounded-xl border border-rose-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-rose-500 focus:outline-none dark:border-rose-800 dark:bg-slate-900 dark:text-white">
                    </div>
                @endif
                <button type="submit"
                        class="rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700">
                    Hapus Akun
                </button>
            </form>
        </div>
    </div>
@endsection