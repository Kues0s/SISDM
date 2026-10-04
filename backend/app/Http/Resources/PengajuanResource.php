<?php

namespace App\Http\Resources;

use App\Enums\StatusPengajuan;
use App\Enums\StatusPeriode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PengajuanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $allowedActions = $this->computeAllowedActions();

        return [
            'id_pengajuan' => $this->ID_PENGAJUAN,
            'id_pegawai' => $this->ID_PEGAWAI,
            'id_periode' => $this->ID_PERIODE,
            'tanggal_pengajuan' => $this->TANGGAL_PENGAJUAN?->format('Y-m-d'),
            'status_pengajuan' => $this->STATUS_PENGAJUAN,
            'catatan_verifikator' => $this->CATATAN_VERIFIKATOR,
            'allowed_actions' => $allowedActions,
            'detail_kgb' => new DetailKgbResource($this->whenLoaded('detailKgb')),
            'pegawai' => new PegawaiResource($this->whenLoaded('pegawai')),
            'periode_pengajuan' => new PeriodePengajuanResource($this->whenLoaded('periodePengajuan')),
            'persyaratan_pengajuan' => PersyaratanPengajuanResource::collection($this->whenLoaded('persyaratanPengajuan')),
        ];
    }

    private function computeAllowedActions(): array
    {
        $status = $this->STATUS_PENGAJUAN;
        $periodeDibuka = $this->isPeriodeDibuka();

        return match ($status) {
            StatusPengajuan::DRAFT->value, StatusPengajuan::DRAFT => $periodeDibuka
                ? ['update_kgb', 'upload', 'submit']
                : ['update_kgb'],

            StatusPengajuan::PERLU_PERBAIKAN->value, StatusPengajuan::PERLU_PERBAIKAN => $periodeDibuka
                ? ['update_kgb', 'upload_revision', 'resubmit']
                : [],

            StatusPengajuan::DIAJUKAN->value, StatusPengajuan::DIAJUKAN => ['mulai_verifikasi'],

            StatusPengajuan::SEDANG_DIVERIFIKASI->value, StatusPengajuan::SEDANG_DIVERIFIKASI => ['verifikasi_berkas', 'buat_keputusan'],

            default => [],
        };
    }

    private function isPeriodeDibuka(): bool
    {
        $periode = $this->relationLoaded('periodePengajuan')
            ? $this->periodePengajuan
            : $this->periodePengajuan()->first();

        if (!$periode) {
            return false;
        }

        $statusPeriode = $periode->STATUS_PERIODE;

        return $statusPeriode === StatusPeriode::DIBUKA->value
            || $statusPeriode === StatusPeriode::DIBUKA;
    }
}
