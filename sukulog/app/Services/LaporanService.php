<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\StatusStok;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\DataBarang;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class LaporanService
{
    /**
     * @return array{
     *     periode: array{tanggal_awal: string, tanggal_akhir: string},
     *     dibuat: string,
     *     baris: array<int, array{
     *         barang: DataBarang,
     *         total_masuk: int,
     *         total_keluar: int,
     *         stok_akhir: int,
     *         status: StatusStok
     *     }>,
     *     peringatan: array<int, array{barang: DataBarang, kekurangan: int, status: StatusStok}>,
     *     detail_masuk: Collection<int, BarangMasuk>,
     *     detail_keluar: Collection<int, BarangKeluar>,
     *     total: array{
     *         transaksi_masuk: int,
     *         transaksi_keluar: int,
     *         unit_masuk: int,
     *         unit_keluar: int,
     *         stok: int
     *     }
     * }
     */
    public function susun(string $tanggalAwal, string $tanggalAkhir): array
    {
        $daftarBarang = DataBarang::query()
            ->orderBy('kode_barang')
            ->get();

        $rekapMasuk = $this->rekapMutasi(BarangMasuk::query(), $tanggalAwal, $tanggalAkhir);
        $rekapKeluar = $this->rekapMutasi(BarangKeluar::query(), $tanggalAwal, $tanggalAkhir);

        $baris = [];
        $totalUnitMasuk = 0;
        $totalUnitKeluar = 0;
        $totalStok = 0;

        foreach ($daftarBarang as $barang) {
            $totalMasuk = $rekapMasuk[$barang->kode_barang] ?? 0;
            $totalKeluar = $rekapKeluar[$barang->kode_barang] ?? 0;

            $baris[] = [
                'barang' => $barang,
                'total_masuk' => $totalMasuk,
                'total_keluar' => $totalKeluar,
                'stok_akhir' => $barang->jumlah_stok,
                'status' => $barang->statusStok(),
            ];

            $totalUnitMasuk += $totalMasuk;
            $totalUnitKeluar += $totalKeluar;
            $totalStok += $barang->jumlah_stok;
        }

        $peringatan = DataBarang::query()
            ->perluRestok()
            ->orderBy('kode_barang')
            ->get()
            ->map(static fn (DataBarang $barang): array => [
                'barang' => $barang,
                'kekurangan' => $barang->kekuranganStok(),
                'status' => $barang->statusStok(),
            ])
            ->all();

        $detailMasuk = BarangMasuk::query()
            ->with('barang')
            ->whereBetween('tanggal', [$tanggalAwal, $tanggalAkhir])
            ->orderBy('tanggal')
            ->orderBy('no_transaksi_masuk')
            ->get();

        $detailKeluar = BarangKeluar::query()
            ->with('barang')
            ->whereBetween('tanggal', [$tanggalAwal, $tanggalAkhir])
            ->orderBy('tanggal')
            ->orderBy('no_transaksi_keluar')
            ->get();

        return [
            'periode' => [
                'tanggal_awal' => $tanggalAwal,
                'tanggal_akhir' => $tanggalAkhir,
            ],
            'dibuat' => now()->format('d-m-Y H:i'),
            'baris' => $baris,
            'peringatan' => $peringatan,
            'detail_masuk' => $detailMasuk,
            'detail_keluar' => $detailKeluar,
            'total' => [
                'transaksi_masuk' => $detailMasuk->count(),
                'transaksi_keluar' => $detailKeluar->count(),
                'unit_masuk' => $totalUnitMasuk,
                'unit_keluar' => $totalUnitKeluar,
                'stok' => $totalStok,
            ],
        ];
    }

    /**
     * @param  Builder<BarangMasuk|BarangKeluar>  $query
     * @return array<string, int>
     */
    private function rekapMutasi(Builder $query, string $tanggalAwal, string $tanggalAkhir): array
    {
        return $query
            ->whereBetween('tanggal', [$tanggalAwal, $tanggalAkhir])
            ->groupBy('kode_barang')
            ->selectRaw('kode_barang, SUM(jumlah) AS total')
            ->pluck('total', 'kode_barang')
            ->map(static fn (mixed $total): int => (int) $total)
            ->all();
    }
}
