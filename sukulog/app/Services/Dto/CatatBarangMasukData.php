<?php

declare(strict_types=1);

namespace App\Services\Dto;

final readonly class CatatBarangMasukData
{
    public function __construct(
        public string $tanggal,
        public string $kodeBarang,
        public int $jumlah,
        public string $namaPemasok,
        public string $noSuratJalan,
    ) {}
}
