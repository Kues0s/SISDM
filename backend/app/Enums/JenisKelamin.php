<?php

namespace App\Enums;

enum JenisKelamin: string
{
    case LAKI_LAKI = 'laki-laki';
    case PEREMPUAN = 'perempuan';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
