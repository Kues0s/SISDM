<?php

namespace App\Enums;

enum KeputusanApproval: string
{
    case DISETUJUI = 'disetujui';
    case DITOLAK = 'ditolak';
    case PERLU_PERBAIKAN = 'perlu_perbaikan';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
