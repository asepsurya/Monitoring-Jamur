<?php

use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\DeviceSettingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::post('/monitoring/mode', [DashboardController::class, 'switchMode'])->name('monitoring.mode');
Route::post('/alerts/{alert}/resolve', [DashboardController::class, 'resolveAlert'])->name('alerts.resolve');

Route::post('/devices', [DeviceSettingController::class, 'store'])->name('devices.store');
Route::post('/devices/{device}/relay', [DeviceSettingController::class, 'updateRelay'])->name('devices.relay');
Route::post('/devices/{device}/mode', [DeviceSettingController::class, 'setMode'])->name('devices.mode');
Route::get('/devices/{device}/settings', [DeviceSettingController::class, 'edit'])->name('devices.settings');
Route::put('/devices/{device}/settings', [DeviceSettingController::class, 'update'])->name('devices.update');
Route::delete('/devices/{device}', [DeviceSettingController::class, 'destroy'])->name('devices.destroy');
Route::post('/devices/{device}/regenerate-token', [DeviceSettingController::class, 'regenerateToken'])->name('devices.regenerate-token');
