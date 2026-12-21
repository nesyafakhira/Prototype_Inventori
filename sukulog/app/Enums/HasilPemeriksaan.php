<?php

declare(strict_types=1);

namespace App\Enums;

enum HasilPemeriksaan: string
{
    case Sesuai = 'sesuai';
    case TidakSesuai = 'tidak_sesuai';

    public function label(): string
    {
        return match ($this) {
            self::Sesuai => 'Sesuai',
            self::TidakSesuai => 'Tidak Sesuai',
        };
    }

    public function bolehDisimpan(): bool
    {
        return $this === self::Sesuai;
    }
}
