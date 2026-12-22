<?php

namespace App\Enums;

enum MonitoringSeverity: string
{
    case Info = 'info';
    case Warning = 'warning';
    case Critical = 'critical';

    public function label(): string
    {
        return match ($this) {
            self::Info => 'Info',
            self::Warning => 'Perhatian',
            self::Critical => 'Kritis',
        };
    }
}
