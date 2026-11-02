<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePeriodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->KODE_ROLE === 'ADMN';
    }

    public function rules(): array
    {
        return [
            'nama_periode' => ['sometimes', 'required', 'string', 'max:100'],
            'tahun'        => ['sometimes', 'required', 'integer', 'min:2000', 'max:2100'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_periode.required' => 'Nama periode wajib diisi.',
            'nama_periode.max'      => 'Nama periode maksimal 100 karakter.',
            'tahun.required'        => 'Tahun wajib diisi.',
            'tahun.integer'         => 'Tahun harus berupa angka.',
            'tahun.min'             => 'Tahun tidak valid.',
            'tahun.max'             => 'Tahun tidak valid.',
        ];
    }
}
