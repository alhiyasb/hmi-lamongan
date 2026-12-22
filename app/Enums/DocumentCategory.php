<?php

namespace App\Enums;

enum DocumentCategory: string
{
    case AdArt = 'ad_art';
    case Panduan = 'panduan';
    case Sk = 'sk';
    case Rilis = 'rilis';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::AdArt => 'AD/ART',
            self::Panduan => 'Panduan',
            self::Sk => 'Surat Keputusan',
            self::Rilis => 'Rilis Resmi',
            self::Lainnya => 'Lainnya',
        };
    }
}
