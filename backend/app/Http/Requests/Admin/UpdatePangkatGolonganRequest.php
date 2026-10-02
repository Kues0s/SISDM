<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePangkatGolonganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->KODE_ROLE === 'ADMN';
    }

    public function rules(): array
    {
        return [
            'nama_pangkat'   => ['sometimes', 'required', 'string', 'max:50'],
            'golongan_ruang' => ['sometimes', 'required', 'string', 'max:10'],
            'urutan_tingkat' => ['sometimes', 'required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_pangkat.required'   => 'Nama pangkat tidak boleh kosong.',
            'nama_pangkat.max'        => 'Nama pangkat maksimal 50 karakter.',
            'golongan_ruang.required' => 'Golongan ruang tidak boleh kosong.',
            'golongan_ruang.max'      => 'Golongan ruang maksimal 10 karakter.',
            'urutan_tingkat.required' => 'Urutan tingkat tidak boleh kosong.',
            'urutan_tingkat.integer'  => 'Urutan tingkat harus berupa angka.',
            'urutan_tingkat.min'      => 'Urutan tingkat minimal 1.',
        ];
    }
}
