<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PeriodePengajuanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_periode'     => $this->ID_PERIODE,
            'id_layanan'     => $this->ID_LAYANAN,
            'nama_periode'   => $this->NAMA_PERIODE,
            'tahun'          => (int) $this->TAHUN,
            'status_periode' => $this->STATUS_PERIODE,
            'ditutup_pada'   => $this->DITUTUP_PADA?->format('Y-m-d H:i:s'),
            'jenis_layanan'  => new JenisLayananResource($this->whenLoaded('jenisLayanan')),
        ];
    }
}
