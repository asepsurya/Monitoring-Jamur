@extends('layouts.auth')

@section('title', 'Masuk — JamurSense IoT')
@section('heading', 'Masuk')
@section('subheading', 'Masuk untuk memantau kumbung jamur Anda.')

@section('content')
    {{-- Login dengan Google (di atas) --}}
    <a href="{{ route('auth.google.redirect') }}"
       class="mb-4 inline-flex w-full items-center justify-center gap-2.5 rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700">
        <svg class="h-5 w-5" viewBox="0 0 24 24">
            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 01-2.2 3.32v2.77h3.57c2.08-1.92 3.27-4.74 3.27-8.1z"/>
            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84A11 11 0 0012 23z"/>
            <path fill="#FBBC05" d="M5.84 14.09a6.6 6.6 0 010-4.18V7.07H2.18a11 11 0 000 9.86l3.66-2.84z"/>
            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1A11 11 0 002.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
        </svg>
        <span>Masuk dengan Google</span>
    </a>

    <div class="my-4 flex items-center gap-3">
        <span class="h-px flex-1 bg-slate-200 dark:bg-slate-700"></span>
        <span class="text-[11px] font-medium uppercase tracking-wider text-slate-400 dark:text-slate-500">atau</span>
        <span class="h-px flex-1 bg-slate-200 dark:bg-slate-700"></span>
    </div>

    <form action="{{ route('login.store') }}" method="POST" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                   placeholder="nama@email.com"
                   class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
        </div>
        <div>
            <div class="flex items-center justify-between">
                <label for="password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Kata Sandi</label>
                @if(Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-[11px] font-semibold text-emerald-600 hover:underline dark:text-emerald-400">Lupa sandi?</a>
                @endif
            </div>
            <input type="password" id="password" name="password" required
                   placeholder="••••••••"
                   class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
        </div>
        <label class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
            <input type="checkbox" name="remember" value="1"
                   class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 dark:border-slate-600 dark:bg-slate-700">
            <span>Ingat saya</span>
        </label>
        <button type="submit"
                class="w-full rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
            Masuk
        </button>
    </form>

    @if(Route::has('register'))
        <p class="mt-4 text-center text-xs text-slate-500 dark:text-slate-400">
            Belum punya akun?
            <a href="{{ route('register') }}" class="font-semibold text-emerald-600 hover:underline dark:text-emerald-400">Daftar</a>
        </p>
    @endif

    {{-- Copyright --}}
    <p class="mt-6 text-center text-[11px] text-slate-400 dark:text-slate-500">
        &copy; {{ date('Y') }} Asep Surya Somantri. All rights reserved.
    </p>
@endsection