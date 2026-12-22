<?php

namespace App\Enums;

enum UnitType: string
{
    case Cabang = 'cabang';
    case Komisariat = 'komisariat';

    public function label(): string
    {
        return match ($this) {
            self::Cabang => 'Cabang',
            self::Komisariat => 'Komisariat',
        };
    }
}
