<?php

namespace App\Http\Requests\Admin;

use App\Enums\StatusPeriode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePeriodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->KODE_ROLE === 'ADMN';
    }

    public function rules(): array
    {
        return [
            'id_layanan'     => ['required', 'integer', 'exists:JENIS_LAYANAN,ID_LAYANAN'],
            'nama_periode'   => ['required', 'string', 'max:100'],
            'tahun'          => ['required', 'integer', 'min:2000', 'max:2100'],
            'status_periode' => ['nullable', Rule::in(StatusPeriode::values())],
        ];
    }

    public function messages(): array
    {
        return [
            'id_layanan.required'     => 'Layanan wajib dipilih.',
            'id_layanan.exists'       => 'Layanan tidak ditemukan.',
            'nama_periode.required'   => 'Nama periode wajib diisi.',
            'nama_periode.max'        => 'Nama periode maksimal 100 karakter.',
            'tahun.required'          => 'Tahun kalender wajib diisi.',
            'tahun.integer'           => 'Tahun harus berupa angka.',
            'tahun.min'               => 'Tahun tidak valid.',
            'tahun.max'               => 'Tahun tidak valid.',
            'status_periode.in'       => 'Status periode harus bernilai DIBUKA atau DITUTUP.',
        ];
    }
}
