<?php

namespace App\Http\Requests\Verifikator;

use Illuminate\Foundation\Http\FormRequest;

class VerifikasiBerkasRequest extends FormRequest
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
            'status_verifikasi' => 'required|in:valid,revisi',
            'catatan'           => 'required_if:status_verifikasi,revisi|nullable|string|max:255',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status_verifikasi.required' => 'Status verifikasi wajib diisi.',
            'status_verifikasi.in'       => 'Status verifikasi harus berupa valid atau revisi.',
            'catatan.required_if'        => 'Catatan wajib diisi jika status verifikasi adalah revisi.',
            'catatan.string'             => 'Catatan harus berupa teks.',
            'catatan.max'                => 'Catatan tidak boleh lebih dari 255 karakter.',
        ];
    }
}
