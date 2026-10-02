<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePersyaratanMasterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->KODE_ROLE === 'ADMN';
    }

    public function rules(): array
    {
        return [
            'id_layanan'       => ['sometimes', 'required', 'integer', 'exists:JENIS_LAYANAN,ID_LAYANAN'],
            'nama_persyaratan' => ['sometimes', 'required', 'string', 'max:150'],
            'wajib'            => ['sometimes', 'required', 'boolean'],
            'urutan'           => ['sometimes', 'required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_layanan.required'       => 'Layanan tidak boleh kosong.',
            'id_layanan.exists'         => 'Layanan tidak ditemukan.',
            'nama_persyaratan.required' => 'Nama persyaratan tidak boleh kosong.',
            'nama_persyaratan.max'      => 'Nama persyaratan maksimal 150 karakter.',
            'wajib.required'            => 'Status wajib harus ditentukan (0 atau 1).',
            'wajib.boolean'             => 'Status wajib harus berupa boolean (0 atau 1).',
            'urutan.required'           => 'Nomor urutan tidak boleh kosong.',
            'urutan.integer'            => 'Nomor urutan harus berupa bilangan bulat.',
            'urutan.min'                => 'Nomor urutan harus bilangan positif minimal 1.',
        ];
    }
}
