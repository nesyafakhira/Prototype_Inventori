<?php

declare(strict_types=1);

namespace App\Services\Dto;

final readonly class HasilBarangKeluar
{
    public function __construct(
        public int $noTransaksi,
        public int $sisaStok,
        public bool $perluRestok,
    ) {}
}
