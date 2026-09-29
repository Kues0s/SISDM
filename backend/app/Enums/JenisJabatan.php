<?php

namespace App\Enums;

enum JenisJabatan: string
{
    case STRUKTURAL = 'struktural';
    case FUNGSIONAL = 'fungsional';
    case PELAKSANA = 'pelaksana';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
