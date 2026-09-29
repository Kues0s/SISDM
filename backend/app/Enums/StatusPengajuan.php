<?php

namespace App\Enums;

enum StatusPengajuan: string
{
    case DRAFT = 'draft';
    case DIAJUKAN = 'diajukan';
    case SEDANG_DIVERIFIKASI = 'sedang_diverifikasi';
    case PERLU_PERBAIKAN = 'perlu_perbaikan';
    case DISETUJUI_VERIFIKATOR = 'disetujui_verifikator';
    case DITOLAK = 'ditolak';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
