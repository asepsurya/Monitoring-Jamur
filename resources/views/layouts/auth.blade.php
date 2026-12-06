<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Autentikasi — JamurSense IoT')</title>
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
    <script>tailwind.config = { darkMode: 'class' };</script>
</head>
<body class="flex min-h-full items-center justify-center bg-slate-50 px-4 py-8 text-slate-800 antialiased transition-colors duration-200 dark:bg-slate-950 dark:text-slate-100">
    <div class="w-full max-w-sm">
        <div class="mb-6 flex flex-col items-center text-center">
            <a href="{{ route('dashboard') }}" class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-lg">
                <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c-4.97 0-9 3.582-9 8 0 1.657.895 3 2 3h14c1.105 0 2-1.343 2-3 0-4.418-4.03-8-9-8zm-2 11v5a2 2 0 104 0v-5" />
                </svg>
            </a>
            <h1 class="mt-4 text-xl font-bold tracking-tight text-slate-900 dark:text-white">@yield('heading', 'JamurSense IoT')</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">@yield('subheading', 'Sistem Pemantauan & Kontrol Kumbung Jamur')</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            @if(session('status'))
                <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                    {{ session('status') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-200">
                    <ul class="list-disc pl-4">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>

        <p class="mt-6 text-center text-[11px] text-slate-400 dark:text-slate-500">
            &copy; {{ date('Y') }} JamurSense IoT
        </p>
    </div>
</body>
</html>