<?php

namespace App\Http\Requests\Pegawai;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDetailKgbRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'gaji_pokok_lama' => 'required|integer|min:1',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'gaji_pokok_lama.required' => 'Gaji pokok lama wajib diisi.',
            'gaji_pokok_lama.integer'  => 'Gaji pokok lama harus berupa angka.',
            'gaji_pokok_lama.min'      => 'Gaji pokok lama minimal bernilai 1.',
        ];
    }
}
