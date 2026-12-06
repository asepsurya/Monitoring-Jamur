<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class StoreTelemetryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'device_code' => ['required', 'string', 'max:64', 'exists:devices,code'],
            'temperature' => ['required', 'numeric', 'between:-40,125'],
            'humidity' => ['required', 'numeric', 'between:0,100'],
            'relay_temp_on' => ['required', 'boolean'],
            'relay_rh_on' => ['required', 'boolean'],
            'led_on' => ['required', 'boolean'],
            'rssi' => ['nullable', 'integer', 'between:-120,0'],
            'wifi_ssid' => ['nullable', 'string', 'max:64'],
            'wifi_speed' => ['nullable', 'integer', 'between:0,10000'],
            'uptime' => ['nullable', 'integer', 'min:0'],
            'power_watt' => ['nullable', 'numeric', 'min:0'],
            'recorded_at' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'device_code.exists' => 'Kode perangkat tidak terdaftar di sistem.',
            'temperature.between' => 'Nilai suhu harus berada di antara -40°C hingga 125°C.',
            'humidity.between' => 'Nilai kelembapan (RH) harus berada di antara 0% hingga 100%.',
        ];
    }
}
