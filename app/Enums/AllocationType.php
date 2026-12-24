<?php

declare(strict_types=1);

namespace App\Enums;

enum AllocationType: string
{
    case Fixed = 'fixed';
    case Percent = 'percent';
    case Remainder = 'remainder';

    public function label(): string
    {
        return match ($this) {
            self::Fixed => 'Tetap',
            self::Percent => 'Persen',
            self::Remainder => 'Sisa',
        };
    }
}
