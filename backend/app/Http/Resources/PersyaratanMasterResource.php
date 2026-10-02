<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PersyaratanMasterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_persyaratan'   => $this->ID_PERSYARATAN,
            'id_layanan'       => $this->ID_LAYANAN,
            'nama_persyaratan' => $this->NAMA_PERSYARATAN,
            'wajib'            => (bool) $this->WAJIB,
            'urutan'           => (int) $this->URUTAN,
            'jenis_layanan'    => new JenisLayananResource($this->whenLoaded('jenisLayanan')),
        ];
    }
}
