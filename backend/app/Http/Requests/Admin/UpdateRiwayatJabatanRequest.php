<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRiwayatJabatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->KODE_ROLE === 'ADMN';
    }

    public function rules(): array
    {
        return [
            'id_jabatan'  => ['sometimes', 'required', 'integer', 'exists:JABATAN,ID_JABATAN'],
            'tmt_jabatan' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'nomer_sk'    => ['sometimes', 'required', 'string', 'max:100'],
            'tanggal_sk'  => ['sometimes', 'required', 'date_format:Y-m-d'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_jabatan.required'         => 'Jabatan tidak boleh kosong.',
            'id_jabatan.exists'           => 'Jabatan tidak ditemukan.',
            'tmt_jabatan.required'        => 'TMT jabatan tidak boleh kosong.',
            'tmt_jabatan.date_format'     => 'Format TMT jabatan harus YYYY-MM-DD.',
            'nomer_sk.required'           => 'Nomor SK tidak boleh kosong.',
            'nomer_sk.max'                => 'Nomor SK maksimal 100 karakter.',
            'tanggal_sk.required'         => 'Tanggal SK tidak boleh kosong.',
            'tanggal_sk.date_format'      => 'Format tanggal SK harus YYYY-MM-DD.',
        ];
    }
}
