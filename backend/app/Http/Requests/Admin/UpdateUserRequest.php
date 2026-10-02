<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->KODE_ROLE === 'ADMN';
    }

    public function rules(): array
    {
        $userId = $this->route('id') ?? $this->route('user');

        return [
            'username' => ['sometimes', 'required', 'string', 'max:50', 'unique:USERS,USERNAME,'.$userId.',USER_ID'],
            'email'    => ['nullable', 'email', 'max:100'],
            'id_role'  => ['sometimes', 'required', 'integer', 'exists:ROLES,ID_ROLE'],
        ];
    }

    public function messages(): array
    {
        return [
            'username.required' => 'Nama pengguna (username) tidak boleh kosong.',
            'username.unique'   => 'Nama pengguna (username) sudah digunakan oleh akun lain.',
            'username.max'      => 'Nama pengguna maksimal 50 karakter.',
            'email.email'       => 'Format alamat email tidak valid.',
            'email.max'         => 'Alamat email maksimal 100 karakter.',
            'id_role.required'  => 'Peran (role) akun tidak boleh kosong.',
            'id_role.exists'    => 'Peran yang dipilih tidak valid.',
        ];
    }
}
