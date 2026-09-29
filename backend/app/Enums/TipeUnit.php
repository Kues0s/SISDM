<?php

namespace App\Enums;

enum TipeUnit: string
{
    case BNNP = 'BNNP';
    case BNNK = 'BNNK';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
