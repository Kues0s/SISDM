<?php

namespace App\Enums;

enum StatusLayanan: string
{
    case AKTIF = 'aktif';
    case NONAKTIF = 'nonaktif';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
