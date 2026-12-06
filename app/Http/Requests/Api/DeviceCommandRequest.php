<?php

namespace App\Http\Requests\Api;

use App\Models\Device;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DeviceCommandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'temp_on_threshold' => ['sometimes', 'numeric', 'between:0,100'],
            'temp_off_threshold' => ['sometimes', 'numeric', 'between:0,100'],
            'rh_on_threshold' => ['sometimes', 'numeric', 'between:0,100'],
            'rh_off_threshold' => ['sometimes', 'numeric', 'between:0,100'],
            'telemetry_interval_ms' => ['sometimes', 'integer', 'between:500,3600000'],
            'offline_timeout_seconds' => ['sometimes', 'integer', 'between:10,86400'],
            'control_mode' => ['sometimes', 'string', Rule::in([Device::MODE_AUTO, Device::MODE_MANUAL])],
            'manual_relay_temp' => ['sometimes', 'boolean'],
            'manual_relay_rh' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $deviceCode = $this->route('device_code');
                $device = $this->attributes->get('device')
                    ?? Device::query()->where('code', $deviceCode)->first();

                if (! $device) {
                    return;
                }

                $tempOn = (float) ($this->input('temp_on_threshold', $device->temp_on_threshold));
                $tempOff = (float) ($this->input('temp_off_threshold', $device->temp_off_threshold));

                if ($tempOff > $tempOn) {
                    $validator->errors()->add(
                        'temp_off_threshold',
                        'Batas suhu OFF harus lebih kecil atau sama dengan batas suhu ON.'
                    );
                }

                $rhOn = (float) ($this->input('rh_on_threshold', $device->rh_on_threshold));
                $rhOff = (float) ($this->input('rh_off_threshold', $device->rh_off_threshold));

                if ($rhOff < $rhOn) {
                    $validator->errors()->add(
                        'rh_off_threshold',
                        'Batas kelembapan OFF harus lebih besar atau sama dengan batas kelembapan ON.'
                    );
                }
            },
        ];
    }
}
