<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LogAktivitasResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_log'      => $this->ID_LOG,
            'user_id'     => $this->USER_ID,
            'aktivitas'   => $this->AKTIVITAS,
            'entity_type' => $this->ENTITY_TYPE,
            'entity_id'   => $this->ENTITY_ID,
            'waktu'       => $this->WAKTU?->format('Y-m-d H:i:s'),
            'user'        => new UserResource($this->whenLoaded('user')),
        ];
    }
}
