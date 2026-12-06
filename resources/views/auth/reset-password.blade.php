@extends('layouts.auth')

@section('title', 'Reset Kata Sandi — JamurSense IoT')
@section('heading', 'Reset Kata Sandi')
@section('subheading', 'Buat kata sandi baru untuk akun Anda.')

@section('content')
    <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label for="email" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required autofocus
                   placeholder="nama@email.com"
                   class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
        </div>
        <div>
            <label for="password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Kata Sandi Baru</label>
            <input type="password" id="password" name="password" required
                   placeholder="Minimal 8 karakter"
                   class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
        </div>
        <div>
            <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Konfirmasi Kata Sandi</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required
                   placeholder="Ulangi kata sandi baru"
                   class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
        </div>
        <button type="submit"
                class="w-full rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
            Reset Kata Sandi
        </button>
    </form>
@endsection