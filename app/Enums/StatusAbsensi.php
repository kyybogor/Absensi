<?php

namespace App\Enums;

enum StatusAbsensi: string
{
    case TepatWaktu = 'tepat_waktu';
    case Telat = 'telat';
    case Izin = 'izin';
    case Sakit = 'sakit';

    public function label(): string
    {
        return match ($this) {
            self::TepatWaktu => 'Tepat Waktu',
            self::Telat => 'Telat',
            self::Izin => 'Izin',
            self::Sakit => 'Sakit',
        };
    }

    public function isTelat(): bool
    {
        return $this === self::Telat;
    }

    public function isTepatWaktu(): bool
    {
        return $this === self::TepatWaktu;
    }

    public function isIzin(): bool
    {
        return $this === self::Izin;
    }

    public function isSakit(): bool
    {
        return $this === self::Sakit;
    }

    public function isIzinAtauSakit(): bool
    {
        return $this === self::Izin || $this === self::Sakit;
    }
}
