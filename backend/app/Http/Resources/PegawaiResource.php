<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PegawaiResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_pegawai'       => $this->ID_PEGAWAI,
            'nip'              => (string) $this->NIP,
            'nama_pegawai'     => $this->NAMA_PEGAWAI,
            'tempat_lahir'     => $this->TEMPAT_LAHIR,
            'tgl_lahir'        => $this->TGL_LAHIR?->format('Y-m-d'),
            'jenis_kelamin'    => $this->JENIS_KELAMIN,
            'nomer_hp'         => $this->NOMER_HP,
            'tmt_kgb_terakhir' => $this->TMT_KGB_TERAKHIR?->format('Y-m-d'),
            'id_unit'          => $this->ID_UNIT,
            'id_jabatan'       => $this->ID_JABATAN,
            'id_pangkat'       => $this->ID_PANGKAT,
            'unit_kerja'       => new UnitKerjaResource($this->whenLoaded('unitKerja')),
            'jabatan'          => new JabatanResource($this->whenLoaded('jabatan')),
            'pangkat_golongan' => new PangkatGolonganResource($this->whenLoaded('pangkatGolongan')),
        ];
    }
}
