<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StorePersyaratanMasterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->KODE_ROLE === 'ADMN';
    }

    public function rules(): array
    {
        return [
            'id_layanan'       => ['required', 'integer', 'exists:JENIS_LAYANAN,ID_LAYANAN'],
            'nama_persyaratan' => ['required', 'string', 'max:128'],
            'wajib'            => ['required', 'boolean'],
            'urutan'           => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_layanan.required'       => 'Layanan wajib dipilih.',
            'id_layanan.exists'         => 'Layanan tidak ditemukan.',
            'nama_persyaratan.required' => 'Nama persyaratan wajib diisi.',
            'nama_persyaratan.max'      => 'Nama persyaratan maksimal 128 karakter.',
            'wajib.required'            => 'Status wajib harus ditentukan (0 atau 1).',
            'wajib.boolean'             => 'Status wajib harus berupa boolean (0 atau 1).',
            'urutan.required'           => 'Nomor urutan wajib diisi.',
            'urutan.integer'            => 'Nomor urutan harus berupa bilangan bulat.',
            'urutan.min'                => 'Nomor urutan harus bilangan positif minimal 1.',
        ];
    }
}
