<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case AdminCabang = 'admin_cabang';
    case Pemantau = 'pemantau';
    case AdminKomisariat = 'admin_komisariat';
    case Pengurus = 'pengurus';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::AdminCabang => 'Admin Cabang',
            self::Pemantau => 'Pemantau Cabang',
            self::AdminKomisariat => 'Admin Komisariat',
            self::Pengurus => 'Pengurus',
        };
    }

    public function isCabangScope(): bool
    {
        return match ($this) {
            self::SuperAdmin, self::AdminCabang, self::Pemantau => true,
            self::AdminKomisariat, self::Pengurus => false,
        };
    }
}