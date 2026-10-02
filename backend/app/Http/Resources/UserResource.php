<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     * PASSWORD is strictly excluded from output.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'user_id'    => $this->USER_ID,
            'id_pegawai' => $this->ID_PEGAWAI,
            'id_role'    => $this->ID_ROLE,
            'username'   => $this->USERNAME,
            'email'      => $this->EMAIL,
            'role'       => new RoleResource($this->whenLoaded('role')),
            'pegawai'    => new PegawaiResource($this->whenLoaded('pegawai')),
        ];
    }
}
