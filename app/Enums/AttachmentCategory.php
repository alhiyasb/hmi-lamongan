<?php

namespace App\Enums;

enum AttachmentCategory: string
{
    case Document = 'document';
    case Photo = 'photo';
    case Proposal = 'proposal';
    case Minutes = 'minutes';
    case Finance = 'finance';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Document => 'Dokumen',
            self::Photo => 'Foto',
            self::Proposal => 'Proposal',
            self::Minutes => 'Notulensi',
            self::Finance => 'Keuangan',
            self::Other => 'Lainnya',
        };
    }
}
