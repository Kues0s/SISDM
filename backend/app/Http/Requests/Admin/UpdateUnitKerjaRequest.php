<?php

namespace App\Http\Requests\Admin;

use App\Enums\TipeUnit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUnitKerjaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->KODE_ROLE === 'ADMN';
    }

    public function rules(): array
    {
        return [
            'nama_unit' => ['sometimes', 'required', 'string', 'max:100'],
            'tipe_unit' => ['sometimes', 'required', Rule::in(TipeUnit::values())],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_unit.required' => 'Nama unit kerja tidak boleh kosong.',
            'nama_unit.max'      => 'Nama unit kerja maksimal 100 karakter.',
            'tipe_unit.required' => 'Tipe unit kerja tidak boleh kosong.',
            'tipe_unit.in'       => 'Tipe unit kerja harus bernilai BNNP atau BNNK.',
        ];
    }
}
