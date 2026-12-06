@extends('layouts.auth')

@section('title', 'Daftar — JamurSense IoT')
@section('heading', 'Buat Akun')
@section('subheading', 'Daftar untuk mulai memantau kumbung jamur.')

@section('content')
    <form action="{{ route('register.store') }}" method="POST" class="space-y-4">
        @csrf
        <div>
            <label for="name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus
                   placeholder="Nama lengkap"
                   class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
        </div>
        <div>
            <label for="email" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required
                   placeholder="nama@email.com"
                   class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
        </div>
        <div>
            <label for="password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Kata Sandi</label>
            <input type="password" id="password" name="password" required
                   placeholder="Minimal 8 karakter"
                   class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
        </div>
        <div>
            <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Konfirmasi Kata Sandi</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required
                   placeholder="Ulangi kata sandi"
                   class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
        </div>
        <button type="submit"
                class="w-full rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
            Daftar
        </button>
    </form>

    <p class="mt-4 text-center text-xs text-slate-500 dark:text-slate-400">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-semibold text-emerald-600 hover:underline dark:text-emerald-400">Masuk</a>
    </p>
@endsection