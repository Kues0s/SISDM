<?php

namespace App\Http\Requests\Admin;

use App\Enums\JenisJabatan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreJabatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->KODE_ROLE === 'ADMN';
    }

    public function rules(): array
    {
        return [
            'nama_jabatan'  => ['required', 'string', 'max:100'],
            'jenis_jabatan' => ['required', Rule::in(JenisJabatan::values())],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_jabatan.required'  => 'Nama jabatan wajib diisi.',
            'nama_jabatan.max'       => 'Nama jabatan maksimal 100 karakter.',
            'jenis_jabatan.required' => 'Jenis jabatan wajib diisi.',
            'jenis_jabatan.in'       => 'Jenis jabatan harus bernilai struktural, fungsional, atau pelaksana.',
        ];
    }
}
