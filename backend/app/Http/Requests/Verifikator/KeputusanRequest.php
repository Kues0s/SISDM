<?php

namespace App\Http\Requests\Verifikator;

use Illuminate\Foundation\Http\FormRequest;

class KeputusanRequest extends FormRequest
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
            'keputusan' => 'required|in:disetujui,ditolak,perlu_perbaikan',
            'catatan'   => 'required_if:keputusan,ditolak|required_if:keputusan,perlu_perbaikan|nullable|string|max:255',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'keputusan.required'  => 'Keputusan wajib diisi.',
            'keputusan.in'        => 'Keputusan harus berupa disetujui, ditolak, atau perlu_perbaikan.',
            'catatan.required_if' => 'Catatan wajib diisi jika keputusan adalah ditolak atau perlu perbaikan.',
            'catatan.string'      => 'Catatan harus berupa teks.',
            'catatan.max'         => 'Catatan tidak boleh lebih dari 255 karakter.',
        ];
    }
}
