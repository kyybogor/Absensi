<?php

namespace App\Enums;

enum Role: string
{
    case Superadmin = 'superadmin';
    case Admin = 'admin';
    case Karyawan = 'karyawan';

    public function label(): string
    {
        return match ($this) {
            self::Superadmin => 'Superadmin',
            self::Admin => 'Admin',
            self::Karyawan => 'Karyawan',
        };
    }

    public function isSuperadmin(): bool
    {
        return $this === self::Superadmin;
    }

    public function isAdmin(): bool
    {
        return $this === self::Admin;
    }

    public function isKaryawan(): bool
    {
        return $this === self::Karyawan;
    }

    public function bisaKelolaAbsensi(): bool
    {
        return $this === self::Superadmin || $this === self::Admin;
    }
}
