<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreRiwayatPangkatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->KODE_ROLE === 'ADMN';
    }

    public function rules(): array
    {
        return [
            'id_pangkat'  => ['required', 'integer', 'exists:PANGKAT_GOLONGAN,ID_PANGKAT'],
            'tmt_pangkat' => ['required', 'date_format:Y-m-d'],
            'nomer_sk'    => ['required', 'string', 'max:100'],
            'tanggal_sk'  => ['required', 'date_format:Y-m-d'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_pangkat.required'         => 'Pangkat/Golongan wajib dipilih.',
            'id_pangkat.exists'           => 'Pangkat/Golongan tidak ditemukan.',
            'tmt_pangkat.required'        => 'TMT pangkat wajib diisi.',
            'tmt_pangkat.date_format'     => 'Format TMT pangkat harus YYYY-MM-DD.',
            'nomer_sk.required'           => 'Nomor SK wajib diisi.',
            'nomer_sk.max'                => 'Nomor SK maksimal 100 karakter.',
            'tanggal_sk.required'         => 'Tanggal SK wajib diisi.',
            'tanggal_sk.date_format'      => 'Format tanggal SK harus YYYY-MM-DD.',
        ];
    }
}
