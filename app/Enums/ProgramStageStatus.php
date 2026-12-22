<?php

namespace App\Enums;

enum ProgramStageStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Skipped = 'skipped';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::InProgress => 'Berjalan',
            self::Completed => 'Selesai',
            self::Skipped => 'Dilewati',
        };
    }
}
