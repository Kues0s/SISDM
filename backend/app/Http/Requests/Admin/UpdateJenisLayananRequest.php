<?php

namespace App\Http\Requests\Admin;

use App\Enums\StatusLayanan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateJenisLayananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->KODE_ROLE === 'ADMN';
    }

    public function rules(): array
    {
        $layananId = $this->route('id') ?? $this->route('jenis_layanan');

        return [
            'kode_layanan'   => ['sometimes', 'required', 'string', 'max:8', 'unique:JENIS_LAYANAN,KODE_LAYANAN,'.$layananId.',ID_LAYANAN'],
            'nama_layanan'   => ['sometimes', 'required', 'string', 'max:64'],
            'kategori'       => ['sometimes', 'nullable', 'string', 'max:128'],
            'status_layanan' => ['sometimes', 'required', Rule::in(StatusLayanan::values())],
        ];
    }

    public function messages(): array
    {
        return [
            'kode_layanan.required'   => 'Kode layanan tidak boleh kosong.',
            'kode_layanan.unique'     => 'Kode layanan sudah digunakan.',
            'kode_layanan.max'        => 'Kode layanan maksimal 8 karakter.',
            'nama_layanan.required'   => 'Nama layanan tidak boleh kosong.',
            'nama_layanan.max'        => 'Nama layanan maksimal 64 karakter.',
            'kategori.max'            => 'Kategori layanan maksimal 128 karakter.',
            'status_layanan.required' => 'Status layanan tidak boleh kosong.',
            'status_layanan.in'       => 'Status layanan harus bernilai aktif atau nonaktif.',
        ];
    }
}
