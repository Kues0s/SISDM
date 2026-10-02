<?php

namespace App\Http\Requests\Admin;

use App\Enums\TipeUnit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUnitKerjaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->KODE_ROLE === 'ADMN';
    }

    public function rules(): array
    {
        return [
            'nama_unit' => ['required', 'string', 'max:100'],
            'tipe_unit' => ['required', Rule::in(TipeUnit::values())],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_unit.required' => 'Nama unit kerja wajib diisi.',
            'nama_unit.max'      => 'Nama unit kerja maksimal 100 karakter.',
            'tipe_unit.required' => 'Tipe unit kerja wajib diisi.',
            'tipe_unit.in'       => 'Tipe unit kerja harus bernilai BNNP atau BNNK.',
        ];
    }
}
