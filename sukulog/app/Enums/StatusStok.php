<?php

declare(strict_types=1);

namespace App\Enums;

enum StatusStok: string
{
    case Aman = 'aman';
    case PerluRestok = 'perlu_restok';
    case Habis = 'habis';

    public static function dari(int $jumlahStok, int $stokMinimum): self
    {
        if ($jumlahStok === 0) {
            return self::Habis;
        }

        if ($jumlahStok <= $stokMinimum) {
            return self::PerluRestok;
        }

        return self::Aman;
    }

    public function label(): string
    {
        return match ($this) {
            self::Aman => 'Aman',
            self::PerluRestok => 'Perlu Restok',
            self::Habis => 'Habis',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Aman => 'success',
            self::PerluRestok => 'warning',
            self::Habis => 'danger',
        };
    }
}
