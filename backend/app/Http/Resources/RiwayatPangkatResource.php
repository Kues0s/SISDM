<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RiwayatPangkatResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_riwayat_pangkat' => $this->ID_RIWAYAT_PANGKAT,
            'id_pegawai'         => $this->ID_PEGAWAI,
            'id_pangkat'         => $this->ID_PANGKAT,
            'tmt_pangkat'        => $this->TMT_PANGKAT?->format('Y-m-d'),
            'nomer_sk'           => $this->NOMER_SK,
            'tanggal_sk'         => $this->TANGGAL_SK?->format('Y-m-d'),
            'pangkat_golongan'   => new PangkatGolonganResource($this->whenLoaded('pangkatGolongan')),
        ];
    }
}
