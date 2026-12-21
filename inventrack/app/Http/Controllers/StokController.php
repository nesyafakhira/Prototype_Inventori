<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Boundaries\HalamanStok;
use App\Enums\StatusStok;
use App\Models\DataBarang;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;

/** «control» UC-03 Pantau Stok. */
class StokController
{
    public function __construct(
        private readonly DataBarang $m_DataBarang,
        private readonly StokMinimumController $m_StokMinimum,
        private readonly HalamanStok $halamanStok,
    ) {}

    /** @param  array{cari: string, status: string}  $kriteria */
    public function ambilDataStok(array $kriteria): void
    {
        try {
            $daftarBarang = $this->m_DataBarang->cariBarang($kriteria);
        } catch (QueryException $galat) {
            report($galat);
            $this->halamanStok->tampilkanKoneksiGagal('Data stok tidak dapat diambil. Pastikan MySQL/MariaDB sudah berjalan.');

            return;
        }

        if ($daftarBarang->isEmpty()) {
            $this->halamanStok->tampilkanTidakDitemukan('Tidak ada barang yang sesuai pencarian.');

            return;
        }

        foreach ($daftarBarang as $barang) {
            $barang->setAttribute('status_stok', $this->m_StokMinimum->cekStatusStok($barang->kode_barang));
        }

        $this->halamanStok->tampilkanStok($daftarBarang, $this->hitungRingkasan($daftarBarang));
    }

    /**
     * Barang habis ikut dihitung sebagai barang perlu restok (Alt 4b UC-06).
     *
     * @param  Collection<int, DataBarang>  $daftarBarang
     * @return array{total_barang: int, perlu_restok: int, stok_habis: int, peringatan_kedaluwarsa: int}
     */
    private function hitungRingkasan(Collection $daftarBarang): array
    {
        return [
            'total_barang' => $daftarBarang->count(),
            'perlu_restok' => $daftarBarang->where('status_stok', '!==', StatusStok::Aman)->count(),
            'stok_habis' => $daftarBarang->where('status_stok', '===', StatusStok::Habis)->count(),
            'peringatan_kedaluwarsa' => $daftarBarang->filter->adaPeringatanKedaluwarsa()->count(),
        ];
    }
}
