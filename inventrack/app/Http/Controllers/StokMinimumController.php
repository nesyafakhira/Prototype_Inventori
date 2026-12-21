<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\StatusStok;
use App\Models\DataBarang;

/** «control» UC-06 Periksa Stok Minimum; dipanggil oleh UC-02, UC-03, dan UC-04. */
class StokMinimumController
{
    public function __construct(
        private readonly DataBarang $m_DataBarang,
    ) {}

    public function cekStatusStok(string $kode): StatusStok
    {
        $barang = $this->m_DataBarang->ambilDataStok($kode);

        return $this->tentukanStatus($barang->stok_layak, $barang->stok_minimum);
    }

    /** BR-08. */
    private function tentukanStatus(int $jumlahStok, int $stokMinimum): StatusStok
    {
        if ($jumlahStok === 0) {
            return StatusStok::Habis;
        }

        if ($jumlahStok <= $stokMinimum) {
            return StatusStok::PerluRestok;
        }

        return StatusStok::Aman;
    }
}
