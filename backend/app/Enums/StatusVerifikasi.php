<?php

namespace App\Enums;

enum StatusVerifikasi: string
{
    case MENUNGGU_VERIFIKASI = 'menunggu_verifikasi';
    case VALID = 'valid';
    case REVISI = 'revisi';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
