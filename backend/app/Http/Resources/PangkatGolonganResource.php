<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PangkatGolonganResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_pangkat'     => $this->ID_PANGKAT,
            'nama_pangkat'   => $this->NAMA_PANGKAT,
            'golongan_ruang' => $this->GOLONGAN_RUANG,
            'urutan_tingkat' => $this->URUTAN_TINGKAT,
        ];
    }
}
