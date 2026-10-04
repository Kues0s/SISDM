<?php
namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApprovalLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_approval_log' => $this->ID_APPROVAL_LOG,
            'id_pengajuan'    => $this->ID_PENGAJUAN,
            'user_id'         => $this->USER_ID,
            'id_approval'     => $this->ID_APPROVAL,
            'keputusan'       => $this->KEPUTUSAN,
            'catatan'         => $this->CATATAN,
            'waktu'           => $this->WAKTU?->format('Y-m-d H:i:s'),
            'user'            => new UserResource($this->whenLoaded('user')),
        ];
    }
}
