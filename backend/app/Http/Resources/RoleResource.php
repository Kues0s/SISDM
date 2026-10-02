<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_role'   => $this->ID_ROLE,
            'kode_role' => $this->KODE_ROLE,
            'nama_role' => $this->NAMA_ROLE,
        ];
    }
}
