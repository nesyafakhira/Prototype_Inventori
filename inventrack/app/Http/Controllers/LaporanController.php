<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Boundaries\HalamanLaporan;
use App\Enums\StatusStok;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\BatchStok;
use App\Models\DataBarang;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;

/** «control» UC-04 Buat Laporan Stok dan Mutasi; hanya membaca data. */
class LaporanController
{
    private MessageBag $pesan;

    public function __construct(
        private readonly DataBarang $m_DataBarang,
        private readonly BarangMasuk $m_BarangMasuk,
        private readonly BarangKeluar $m_BarangKeluar,
        private readonly StokMinimumController $m_StokMinimum,
        private readonly BatchStok $m_BatchStok,
        private readonly HalamanLaporan $halamanLaporan,
    ) {
        $this->pesan = new MessageBag;
    }

    public function buatLaporan(string $tglAwal, string $tglAkhir): void
    {
        if (! $this->validasiPeriode($tglAwal, $tglAkhir)) {
            $this->halamanLaporan->tampilkanPesanPeriode($this->pesan);

            return;
        }

        $daftarBarang = $this->m_DataBarang->ambilDaftarBarang();
        $rekapMasuk = $this->m_BarangMasuk->rekapBarangMasuk($tglAwal, $tglAkhir);
        $rekapKeluar = $this->m_BarangKeluar->rekapBarangKeluar($tglAwal, $tglAkhir);

        if ($rekapMasuk->isNotEmpty() || $rekapKeluar->isNotEmpty()) {
            $mutasi = $this->hitungMutasi($rekapMasuk, $rekapKeluar);
        } else {
            $mutasi = $this->tetapkanMutasiNol();
        }

        foreach ($daftarBarang as $barang) {
            $barang->setAttribute('status_stok', $this->m_StokMinimum->cekStatusStok($barang->kode_barang));
        }

        if ($daftarBarang->contains('status_stok', '!==', StatusStok::Aman)) {
            $restok = $this->susunDaftarRestok($daftarBarang);
        } else {
            $restok = $this->tetapkanDaftarRestokKosong();
        }

        $this->halamanLaporan->tampilkanLaporan($this->susunLaporan($daftarBarang, $mutasi, $restok));
    }

    /** BR-11. */
    private function validasiPeriode(string $tglAwal, string $tglAkhir): bool
    {
        $this->pesan = Validator::make(
            ['tanggal_awal' => $tglAwal, 'tanggal_akhir' => $tglAkhir],
            [
                'tanggal_awal' => ['bail', 'required', 'date_format:Y-m-d'],
                'tanggal_akhir' => ['bail', 'required', 'date_format:Y-m-d'],
            ],
        )->errors();

        if ($this->pesan->isEmpty() && $tglAwal > $tglAkhir) {
            $this->pesan->add(
                'tanggal_akhir',
                'Periode tidak valid: tanggal akhir harus sama dengan atau setelah tanggal awal.',
            );
        }

        return $this->pesan->isEmpty();
    }

    /**
     * @param  Collection<int, BarangMasuk>  $rekapMasuk
     * @param  Collection<int, BarangKeluar>  $rekapKeluar
     * @return array<string, mixed>
     */
    private function hitungMutasi(Collection $rekapMasuk, Collection $rekapKeluar): array
    {
        $jumlahPerBarang = static fn (Collection $rekap): array => $rekap
            ->groupBy('kode_barang')
            ->map(static fn (Collection $transaksi): int => (int) $transaksi->sum('jumlah'))
            ->all();

        return [
            'masuk' => $jumlahPerBarang($rekapMasuk),
            'keluar' => $jumlahPerBarang($rekapKeluar),
            'rincian_masuk' => $rekapMasuk,
            'rincian_keluar' => $rekapKeluar,
            'keterangan' => null,
        ];
    }

    /** @return array<string, mixed> */
    private function tetapkanMutasiNol(): array
    {
        return [
            'masuk' => [],
            'keluar' => [],
            'rincian_masuk' => new Collection,
            'rincian_keluar' => new Collection,
            'keterangan' => 'Tidak ada transaksi barang masuk maupun keluar pada periode ini. Mutasi bernilai nol.',
        ];
    }

    /**
     * @param  Collection<int, DataBarang>  $daftarBarang
     * @return array{daftar: Collection<int, DataBarang>, keterangan: null}
     */
    private function susunDaftarRestok(Collection $daftarBarang): array
    {
        return [
            'daftar' => $daftarBarang->where('status_stok', '!==', StatusStok::Aman)->values(),
            'keterangan' => null,
        ];
    }

    /** @return array{daftar: Collection<int, DataBarang>, keterangan: string} */
    private function tetapkanDaftarRestokKosong(): array
    {
        return [
            'daftar' => new Collection,
            'keterangan' => 'Tidak ada barang yang mencapai batas stok minimum.',
        ];
    }

    /**
     * @param  Collection<int, DataBarang>  $stok
     * @param  array<string, mixed>  $mutasi
     * @param  array<string, mixed>  $restok
     * @return array<string, mixed>
     */
    private function susunLaporan(Collection $stok, array $mutasi, array $restok): array
    {
        return [
            'stok' => $stok,
            'mutasi' => $mutasi,
            'restok' => $restok,
            'kedaluwarsa' => $this->m_BatchStok->ambilPeringatanKedaluwarsa(),
            'total' => [
                'masuk' => array_sum($mutasi['masuk']),
                'keluar' => array_sum($mutasi['keluar']),
                'stok' => (int) $stok->sum('stok_layak'),
                'kedaluwarsa' => (int) $stok->sum('stok_kedaluwarsa'),
            ],
        ];
    }
}
