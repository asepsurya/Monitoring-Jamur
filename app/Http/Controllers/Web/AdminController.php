<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function users(): View
    {
        $users = User::query()
            ->withCount('devices')
            ->with('devices:id,user_id,code,name,status_online,control_mode')
            ->orderByDesc('is_admin')
            ->orderBy('id')
            ->get();

        return view('admin.users', [
            'users' => $users,
            'totalDevices' => $users->sum('devices_count'),
        ]);
    }

    /**
     * Lepas kepemilikan perangkat (set user_id = null) sehingga kembali
     * muncul di daftar "Perangkat Tersedia".
     */
    public function unlink(Device $device): RedirectResponse
    {
        $device->user_id = null;
        $device->save();

        return back()->with('success', "Perangkat {$device->name} ({$device->code}) dilepas dari akun.");
    }
}
