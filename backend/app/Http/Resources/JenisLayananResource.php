<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JenisLayananResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_layanan'     => $this->ID_LAYANAN,
            'kode_layanan'   => $this->KODE_LAYANAN,
            'nama_layanan'   => $this->NAMA_LAYANAN,
            'kategori'       => $this->KATEGORI,
            'status_layanan' => $this->STATUS_LAYANAN,
        ];
    }
}
