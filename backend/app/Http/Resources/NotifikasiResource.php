<?php
namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotifikasiResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_notifikasi' => $this->ID_NOTIFIKASI,
            'user_id'       => $this->USER_ID,
            'judul'         => $this->JUDUL,
            'pesan'         => $this->PESAN,
            'is_read'       => (bool) $this->IS_READ,
            'created_at'    => $this->CREATED_AT?->format('Y-m-d H:i:s'),
        ];
    }
}
