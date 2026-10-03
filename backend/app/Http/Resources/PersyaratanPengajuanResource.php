<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PersyaratanPengajuanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_item' => $this->ID_ITEM,
            'id_pengajuan' => $this->ID_PENGAJUAN,
            'id_persyaratan' => $this->ID_PERSYARATAN,
            'nama_persyaratan' => $this->NAMA_PERSYARATAN,
            'wajib' => (bool) $this->WAJIB,
            'urutan' => (int) $this->URUTAN,
            'dibekukan_pada' => $this->DIBEKUKAN_PADA?->format('Y-m-d H:i:s'),
            'berkas_terkini' => new DetailBerkasResource($this->whenLoaded('berkasTerkini')),
            'detail_berkas' => DetailBerkasResource::collection($this->whenLoaded('detailBerkas')),
        ];
    }
}
