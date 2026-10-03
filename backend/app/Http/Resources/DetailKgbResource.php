<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DetailKgbResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_pengajuan' => $this->ID_PENGAJUAN,
            'gaji_pokok_lama' => $this->GAJI_POKOK_LAMA !== null ? (int) $this->GAJI_POKOK_LAMA : null,
            'tmt_kgb_diajukan' => $this->TMT_KGB_DIAJUKAN?->format('Y-m-d'),
            'tmt_kgb_terakhir' => $this->TMT_KGB_TERAKHIR?->format('Y-m-d'),
        ];
    }
}
