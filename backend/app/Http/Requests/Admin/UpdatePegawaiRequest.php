<?php

namespace App\Http\Requests\Admin;

use App\Enums\JenisKelamin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePegawaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->KODE_ROLE === 'ADMN';
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('nip') && $this->nip !== null) {
            $this->merge([
                'nip' => preg_replace('/\s+/', '', (string) $this->nip),
            ]);
        }
    }

    public function rules(): array
    {
        $pegawaiId = $this->route('id') ?? $this->route('pegawai');

        return [
            'nip'              => [
                'sometimes',
                'required',
                'string',
                'regex:/^(\d{8}|\d{18})$/',
                Rule::unique('PEGAWAI', 'NIP')->ignore($pegawaiId, 'ID_PEGAWAI'),
            ],
            'nama_pegawai'     => ['sometimes', 'required', 'string', 'max:100'],
            'tempat_lahir'     => ['nullable', 'string', 'max:50'],
            'tgl_lahir'        => ['nullable', 'date_format:Y-m-d'],
            'jenis_kelamin'    => ['nullable', Rule::in(JenisKelamin::values())],
            'nomer_hp'         => ['nullable', 'string', 'max:15', 'regex:/^[0-9]+$/'],
            'tmt_kgb_terakhir' => ['nullable', 'date_format:Y-m-d'],
            'id_unit'          => ['nullable', 'integer', 'exists:UNIT_KERJA,ID_UNIT'],
            'id_jabatan'       => ['nullable', 'integer', 'exists:JABATAN,ID_JABATAN'],
            'id_pangkat'       => ['nullable', 'integer', 'exists:PANGKAT_GOLONGAN,ID_PANGKAT'],
        ];
    }

    public function messages(): array
    {
        return [
            'nip.required'                 => 'NIP/NRP tidak boleh kosong.',
            'nip.regex'                    => 'NIP harus 18 digit atau NRP harus 8 digit, hanya angka.',
            'nip.unique'                   => 'NIP/NRP sudah digunakan oleh pegawai lain.',
            'nama_pegawai.required'        => 'Nama pegawai tidak boleh kosong.',
            'nama_pegawai.max'             => 'Nama pegawai maksimal 100 karakter.',
            'tempat_lahir.max'             => 'Tempat lahir maksimal 50 karakter.',
            'jenis_kelamin.in'             => 'Jenis kelamin harus bernilai laki-laki atau perempuan.',
            'nomer_hp.max'                 => 'Nomor HP maksimal 15 karakter.',
            'nomer_hp.regex'               => 'Nomor HP harus berupa angka.',
            'tgl_lahir.date_format'        => 'Format tanggal lahir harus YYYY-MM-DD.',
            'tmt_kgb_terakhir.date_format' => 'Format TMT KGB terakhir harus YYYY-MM-DD.',
            'id_unit.exists'               => 'Unit kerja tidak ditemukan.',
            'id_jabatan.exists'            => 'Jabatan tidak ditemukan.',
            'id_pangkat.exists'            => 'Pangkat/Golongan tidak ditemukan.',
        ];
    }
}
