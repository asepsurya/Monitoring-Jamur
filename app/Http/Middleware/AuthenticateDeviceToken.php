<?php

namespace App\Http\Middleware;

use App\Models\Device;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateDeviceToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken() ?: $request->header('X-Device-Token');

        if (! $token) {
            return response()->json([
                'success' => false,
                'message' => 'Token perangkat tidak ditemukan. Sertakan header Authorization: Bearer <token> atau X-Device-Token.',
            ], 401);
        }

        $device = Device::query()->where('api_token', $token)->first();

        if (! $device) {
            return response()->json([
                'success' => false,
                'message' => 'Token perangkat tidak valid.',
            ], 401);
        }

        $requestedCode = $request->route('device_code') ?? $request->input('device_code');

        if ($requestedCode !== null && $requestedCode !== $device->code) {
            return response()->json([
                'success' => false,
                'message' => 'Token tidak memiliki akses untuk perangkat ' . $requestedCode . '.',
            ], 403);
        }

        $request->attributes->set('device', $device);

        return $next($request);
    }
}
