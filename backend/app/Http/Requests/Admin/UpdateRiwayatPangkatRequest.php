<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRiwayatPangkatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->KODE_ROLE === 'ADMN';
    }

    public function rules(): array
    {
        return [
            'id_pangkat'  => ['sometimes', 'required', 'integer', 'exists:PANGKAT_GOLONGAN,ID_PANGKAT'],
            'tmt_pangkat' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'nomer_sk'    => ['sometimes', 'required', 'string', 'max:100'],
            'tanggal_sk'  => ['sometimes', 'required', 'date_format:Y-m-d'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_pangkat.required'         => 'Pangkat/Golongan tidak boleh kosong.',
            'id_pangkat.exists'           => 'Pangkat/Golongan tidak ditemukan.',
            'tmt_pangkat.required'        => 'TMT pangkat tidak boleh kosong.',
            'tmt_pangkat.date_format'     => 'Format TMT pangkat harus YYYY-MM-DD.',
            'nomer_sk.required'           => 'Nomor SK tidak boleh kosong.',
            'nomer_sk.max'                => 'Nomor SK maksimal 100 karakter.',
            'tanggal_sk.required'         => 'Tanggal SK tidak boleh kosong.',
            'tanggal_sk.date_format'      => 'Format tanggal SK harus YYYY-MM-DD.',
        ];
    }
}
