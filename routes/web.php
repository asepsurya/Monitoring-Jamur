<?php

use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\ProfileController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\Web\AdminController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\DeviceSettingController;
use App\Http\Controllers\Web\NotificationController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.update');

    Route::get('/auth/google/redirect', [GoogleController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('auth.google.callback');
});

Route::post('/logout', [GoogleController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/verify-email', EmailVerificationPromptController::class)->name('verification.notice');
    Route::get('/verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')->name('verification.send');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::middleware('admin')->group(function () {
        Route::get('/admin/users', [AdminController::class, 'users'])->name('admin.users');
        Route::post('/admin/devices/{device}/unlink', [AdminController::class, 'unlink'])->name('admin.devices.unlink');
    });

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/notifications/alerts', [NotificationController::class, 'alerts'])->name('notifications.alerts');
    Route::get('/notifications/available-devices', [NotificationController::class, 'availableDevices'])->name('notifications.available');
    Route::post('/monitoring/mode', [DashboardController::class, 'switchMode'])->name('monitoring.mode');
    Route::post('/alerts/{alert}/resolve', [DashboardController::class, 'resolveAlert'])->name('alerts.resolve');

    Route::post('/devices', [DeviceSettingController::class, 'store'])->name('devices.store');
    Route::post('/devices/{device}/claim', [DeviceSettingController::class, 'claim'])->name('devices.claim');
    Route::post('/devices/{device}/relay', [DeviceSettingController::class, 'updateRelay'])->name('devices.relay');
    Route::post('/devices/{device}/mode', [DeviceSettingController::class, 'setMode'])->name('devices.mode');
    Route::get('/devices/{device}/settings', [DeviceSettingController::class, 'edit'])->name('devices.settings');
    Route::put('/devices/{device}/settings', [DeviceSettingController::class, 'update'])->name('devices.update');
    Route::delete('/devices/{device}', [DeviceSettingController::class, 'destroy'])->name('devices.destroy');
    Route::post('/devices/{device}/regenerate-token', [DeviceSettingController::class, 'regenerateToken'])->name('devices.regenerate-token');
});
