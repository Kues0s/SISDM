<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UnitKerjaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_unit'   => $this->ID_UNIT,
            'nama_unit' => $this->NAMA_UNIT,
            'tipe_unit' => $this->TIPE_UNIT,
        ];
    }
}
