<?php

namespace App\Enums;

enum PostCategory: string
{
    case Berita = 'berita';
    case Opini = 'opini';
    case Rilis = 'rilis';
    case Kegiatan = 'kegiatan';

    public function label(): string
    {
        return match ($this) {
            self::Berita => 'Berita',
            self::Opini => 'Opini',
            self::Rilis => 'Rilis Resmi',
            self::Kegiatan => 'Kegiatan',
        };
    }
}
