<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->KODE_ROLE === 'ADMN';
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('username') && $this->username !== null) {
            $this->merge([
                'username' => preg_replace('/\s+/', '', (string) $this->username),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'id_pegawai' => ['required', 'integer', 'exists:PEGAWAI,ID_PEGAWAI', 'unique:USERS,ID_PEGAWAI'],
            'id_role'    => ['required', 'integer', 'exists:ROLES,ID_ROLE'],
            'username'   => ['nullable', 'string', 'max:18', 'regex:/^(\d{8}|\d{18})$/', 'unique:USERS,USERNAME'],
            'email'      => ['nullable', 'email', 'max:100'],
            'password'   => ['nullable', 'string', 'min:8'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_pegawai.required' => 'Pegawai wajib dipilih.',
            'id_pegawai.exists'   => 'Pegawai yang dipilih tidak terdaftar di sistem.',
            'id_pegawai.unique'   => 'Pegawai ini sudah memiliki akun pengguna.',
            'id_role.required'    => 'Peran (role) akun wajib dipilih.',
            'id_role.exists'      => 'Peran yang dipilih tidak valid.',
            'username.unique'     => 'Nama pengguna (username) sudah digunakan oleh akun lain.',
            'username.max'        => 'Nama pengguna maksimal 18 karakter.',
            'username.regex'      => 'Username harus berupa 18 digit NIP atau 8 digit NRP, hanya angka.',
            'email.email'         => 'Format alamat email tidak valid.',
            'email.max'           => 'Alamat email maksimal 100 karakter.',
            'password.min'        => 'Kata sandi minimal 8 karakter.',
        ];
    }
}
