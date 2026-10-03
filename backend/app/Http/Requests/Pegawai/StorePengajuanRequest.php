<?php

namespace App\Http\Requests\Pegawai;

use Illuminate\Foundation\Http\FormRequest;

class StorePengajuanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'id_periode' => 'required|integer|exists:PERIODE_PENGAJUAN,ID_PERIODE',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_periode.required' => 'Periode pengajuan wajib diisi.',
            'id_periode.integer'  => 'Periode pengajuan harus berupa angka.',
            'id_periode.exists'   => 'Periode pengajuan yang dipilih tidak ditemukan.',
        ];
    }
}
