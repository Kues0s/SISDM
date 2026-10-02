<?php

namespace App\Http\Requests\Admin;

use App\Enums\JenisJabatan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateJabatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->KODE_ROLE === 'ADMN';
    }

    public function rules(): array
    {
        return [
            'nama_jabatan'  => ['sometimes', 'required', 'string', 'max:100'],
            'jenis_jabatan' => ['sometimes', 'required', Rule::in(JenisJabatan::values())],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_jabatan.required'  => 'Nama jabatan tidak boleh kosong.',
            'nama_jabatan.max'       => 'Nama jabatan maksimal 100 karakter.',
            'jenis_jabatan.required' => 'Jenis jabatan tidak boleh kosong.',
            'jenis_jabatan.in'       => 'Jenis jabatan harus bernilai struktural, fungsional, atau pelaksana.',
        ];
    }
}
