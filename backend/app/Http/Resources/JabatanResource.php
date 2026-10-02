<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JabatanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_jabatan'    => $this->ID_JABATAN,
            'nama_jabatan'  => $this->NAMA_JABATAN,
            'jenis_jabatan' => $this->JENIS_JABATAN,
        ];
    }
}
