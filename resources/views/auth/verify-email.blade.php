@extends('layouts.auth')

@section('title', 'Verifikasi Email — JamurSense IoT')
@section('heading', 'Verifikasi Email')
@section('subheading', 'Periksa kotak masuk Anda untuk tautan verifikasi.')

@section('content')
    <div class="space-y-4">
        <p class="text-sm text-slate-600 dark:text-slate-300">
            Terima kasih telah mendaftar. Sebelum melanjutkan, silakan verifikasi alamat email Anda melalui tautan yang baru kami kirimkan.
        </p>

        <p class="text-xs text-slate-500 dark:text-slate-400">
            Jika tidak menerima email, kami dapat mengirimkannya kembali.
        </p>

        <form action="{{ route('verification.send') }}" method="POST">
            @csrf
            <button type="submit"
                    class="w-full rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                Kirim Ulang Email Verifikasi
            </button>
        </form>

        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="w-full text-center text-xs font-semibold text-slate-500 hover:underline dark:text-slate-400">
                Keluar
            </button>
        </form>
    </div>
@endsection