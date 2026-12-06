<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class RegisterDeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required_without:mac', 'nullable', 'string', 'max:64', 'alpha_dash'],
            'mac' => ['required_without:code', 'nullable', 'string', 'min:12', 'max:17', 'regex:/^[0-9A-Fa-f:.\-]+$/'],
            'name' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'mac.required_without' => 'Alamat MAC atau kode perangkat wajib dikirim.',
            'code.required_without' => 'Alamat MAC atau kode perangkat wajib dikirim.',
            'mac.regex' => 'Format MAC tidak valid (contoh: A4:CF:12:34:AB:CD atau A4CF1234ABCD).',
        ];
    }

    /**
     * Kode perangkat final: pakai input "code" bila ada, jika tidak dari MAC.
     */
    public function resolveCode(): string
    {
        $code = $this->input('code');

        return $code ? strtoupper((string) $code) : 'ESP-'.$this->normalizedMac();
    }

    /**
     * Normalisasi MAC menjadi 12 karakter heksadesimal huruf besar.
     */
    public function normalizedMac(): string
    {
        return strtoupper((string) preg_replace('/[^0-9A-Fa-f]/', '', (string) $this->input('mac')));
    }
}