<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DetailBerkasResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_detail_berkas' => $this->ID_DETAIL_BERKAS,
            'id_item' => $this->ID_ITEM,
            'status_verifikasi' => $this->STATUS_VERIFIKASI,
            'nomer_versi' => (int) $this->NOMER_VERSI,
            'diunggah_pada' => $this->DIUNGGAH_PADA?->format('Y-m-d H:i:s'),
            'catatan' => $this->CATATAN,
        ];
    }
}
