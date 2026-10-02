<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RiwayatJabatanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_riwayat_jabatan' => $this->ID_RIWAYAT,
            'id_pegawai'         => $this->ID_PEGAWAI,
            'id_jabatan'         => $this->ID_JABATAN,
            'tmt_jabatan'        => $this->TMT_JABATAN?->format('Y-m-d'),
            'nomer_sk'           => $this->NOMER_SK,
            'tanggal_sk'         => $this->TANGGAL_SK?->format('Y-m-d'),
            'jabatan'            => new JabatanResource($this->whenLoaded('jabatan')),
        ];
    }
}
