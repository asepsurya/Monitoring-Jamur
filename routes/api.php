<?php

use App\Http\Controllers\Api\AlertController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\TelemetryController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Auto-registrasi perangkat via MAC (publik, rate-limited)
    Route::post('/devices/register', [\App\Http\Controllers\Api\DeviceController::class, 'register'])
        ->middleware('throttle:30,1');

    // Device-authenticated endpoints (requires Bearer or X-Device-Token)
    Route::middleware('auth.device')->group(function () {
        Route::post('/telemetry', [TelemetryController::class, 'store']);
        Route::get('/devices/{device_code}/config', [DeviceController::class, 'config']);
        Route::post('/devices/{device_code}/command', [DeviceController::class, 'command']);
    });

    // Dashboard & monitoring read endpoints
    Route::get('/devices/{device_code}/readings', [DeviceController::class, 'readings']);
    Route::get('/alerts', [AlertController::class, 'index']);
});
