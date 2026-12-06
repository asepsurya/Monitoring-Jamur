<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Mode Data Monitoring
    |--------------------------------------------------------------------------
    |
    | Menentukan sumber data yang dipakai dashboard:
    |   - demo : data simulasi dibuat secara lokal (tidak butuh perangkat nyata)
    |   - real : data ditarik dari API eksternal yang dikonfigurasi di bawah
    |
    | Mode default dapat di-override lewat session (tombol toggle di dashboard).
    |
    */
    'default_mode' => env('MONITORING_MODE', 'demo'),

    'modes' => ['demo', 'real'],

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi API Eksternal (mode real)
    |--------------------------------------------------------------------------
    |
    | URL & kredensial backend IoT eksternal. Kontrak API eksternal diharapkan
    | mengikuti spesifikasi JamurSense (mirror dari endpoint /api/v1 aplikasi ini):
    |
    |   GET {base_url}/devices
    |       -> { "data": [ { device snapshot + latest_* fields } ] }
    |
    |   GET {base_url}/devices/{code}/readings?range=1h|24h|7d&limit=240
    |       -> { "data": { "device": {...}, "readings": [ { reading } ] } }
    |
    */
    'api' => [
        'key' => env('MONITORING_API_KEY'),
        'timeout' => (int) env('MONITORING_API_TIMEOUT', 10),
        'verify_ssl' => (bool) env('MONITORING_API_VERIFY_SSL', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Penyetelan Simulator Demo
    |--------------------------------------------------------------------------
    */
    'demo' => [
        'interval_ms' => (int) env('MONITORING_DEMO_INTERVAL_MS', 2500),
        'temp_base' => 47.8,
        'temp_amplitude' => 2.8,
        'rh_base' => 53.0,
        'rh_amplitude' => 5.5,
    ],

    /*
    |--------------------------------------------------------------------------
    | Throttle Sinkronisasi (detik)
    |--------------------------------------------------------------------------
    | Mencegah request API eksternal berlebihan saat dashboard polling tiap 3s.
    */
    'sync' => [
        'devices_ttl' => (int) env('MONITORING_SYNC_DEVICES_TTL', 10),
        'readings_ttl' => (int) env('MONITORING_SYNC_READINGS_TTL', 3),
    ],

];