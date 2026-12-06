@extends('layouts.auth')

@section('title', 'Lupa Kata Sandi — JamurSense IoT')
@section('heading', 'Lupa Kata Sandi')
@section('subheading', 'Masukkan email Anda untuk menerima tautan reset.')

@section('content')
    <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                   placeholder="nama@email.com"
                   class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
        </div>
        <button type="submit"
                class="w-full rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
            Kirim Tautan Reset
        </button>
    </form>

    <p class="mt-4 text-center text-xs text-slate-500 dark:text-slate-400">
        <a href="{{ route('login') }}" class="font-semibold text-emerald-600 hover:underline dark:text-emerald-400">Kembali ke Masuk</a>
    </p>
@endsection