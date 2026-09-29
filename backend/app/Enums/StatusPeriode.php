<?php

namespace App\Enums;

enum StatusPeriode: string
{
    case DIBUKA = 'DIBUKA';
    case DITUTUP = 'DITUTUP';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
