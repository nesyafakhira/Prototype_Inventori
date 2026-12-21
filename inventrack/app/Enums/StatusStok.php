<?php

declare(strict_types=1);

namespace App\Enums;

enum StatusStok: string
{
    case Aman = 'Aman';
    case PerluRestok = 'Perlu Restok';
    case Habis = 'Habis';

    public function label(): string
    {
        return $this->value;
    }

    public function kelasBadge(): string
    {
        return match ($this) {
            self::Aman => 'text-bg-success',
            self::PerluRestok => 'text-bg-warning',
            self::Habis => 'text-bg-danger',
        };
    }
}
