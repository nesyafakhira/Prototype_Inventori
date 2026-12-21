<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Boundaries\FormMasuk;
use App\Models\BarangMasuk;
use App\Models\BatchStok;
use App\Models\DataBarang;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use RuntimeException;
use Throwable;

/** «control» UC-01 Kelola Barang Masuk. */
class MasukController
{
    private MessageBag $pesan;

    public function __construct(
        private readonly DataBarang $m_DataBarang,
        private readonly BarangMasuk $m_BarangMasuk,
        private readonly BatchStok $m_BatchStok,
        private readonly FormMasuk $formMasuk,
    ) {
        $this->pesan = new MessageBag;
    }

    public function siapkanForm(): void
    {
        $this->formMasuk->tampilkanForm(
            $this->m_DataBarang->ambilDaftarBarang(),
            $this->m_BarangMasuk->ambilRiwayat(),
        );
    }

    /** @param  array<string, string>  $data */
    public function prosesPenerimaan(array $data): void
    {
        if (! $this->validasiPenerimaan($data)) {
            $this->formMasuk->tampilkanPesanValidasi($this->pesan);

            return;
        }

        if ($data['hasil_pemeriksaan'] !== 'sesuai') {
            $this->formMasuk->tampilkanPenolakan(
                'Penerimaan ditolak karena hasil pemeriksaan tidak sesuai. Transaksi tidak dicatat dan stok tidak berubah.',
            );

            return;
        }

        $this->beginTransaction();

        try {
            // Baris barang dikunci lebih dulu agar penerimaan bersamaan antre dan tidak saling mengunci (deadlock).
            $this->m_DataBarang->kunciStok($data['kode_barang']);

            $noTransaksi = $this->m_BarangMasuk->simpanTransaksi($data);
            $this->m_BatchStok->simpanBatch($noTransaksi, $data);

            if (! $this->m_DataBarang->tambahStok($data['kode_barang'], (int) $data['jumlah'])) {
                throw new RuntimeException('Stok '.$data['kode_barang'].' gagal ditambah.');
            }

            $this->commitTransaction();
        } catch (Throwable $galat) {
            $this->rollbackTransaction();
            report($galat);
            $this->formMasuk->tampilkanPesanGagal(
                'Transaksi gagal disimpan karena kesalahan sistem. Tidak ada data maupun stok yang berubah.',
            );

            return;
        }

        $this->formMasuk->tampilkanBerhasil($noTransaksi);
    }

    public function ambilBPB(int $noTransaksi): void
    {
        $dataTransaksi = $this->m_BarangMasuk->ambilTransaksi($noTransaksi);

        if ($dataTransaksi === null) {
            $this->formMasuk->tampilkanPesanGagal('Transaksi barang masuk tidak ditemukan.');

            return;
        }

        $this->formMasuk->tampilkanBPB($dataTransaksi);
    }

    /**
     * BR-02 sampai BR-05, BR-09, dan aturan kedaluwarsa BR-13.
     *
     * @param  array<string, string>  $data
     */
    private function validasiPenerimaan(array $data): bool
    {
        $terdaftar = $this->m_DataBarang->cekTerdaftar($data['kode_barang']);

        if (! $terdaftar) {
            $aturanKedaluwarsa = [];
        } elseif ($this->m_DataBarang->ambilDataStok($data['kode_barang'])->punya_kedaluwarsa) {
            $aturanKedaluwarsa = ['bail', 'required', 'date_format:Y-m-d', 'after:today'];
        } else {
            $aturanKedaluwarsa = ['prohibited'];
        }

        $this->pesan = Validator::make($data, [
            'tanggal' => ['bail', 'required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'kode_barang' => ['required'],
            'jumlah' => ['bail', 'required', 'integer', 'min:1', 'max:2147483647'],
            'tanggal_kedaluwarsa' => $aturanKedaluwarsa,
            'nama_pemasok' => ['bail', 'required', 'max:100'],
            'no_surat_jalan' => ['bail', 'required', 'max:50'],
            'hasil_pemeriksaan' => ['bail', 'required', 'in:sesuai,tidak_sesuai'],
        ], ['kode_barang.required' => 'Pilih barang yang diterima.'])->errors();

        if ($data['kode_barang'] !== '' && ! $terdaftar) {
            $this->pesan->add('kode_barang', 'Barang tidak terdaftar di data barang.');
        }

        return $this->pesan->isEmpty();
    }

    private function beginTransaction(): void
    {
        DB::beginTransaction();
    }

    private function commitTransaction(): void
    {
        DB::commit();
    }

    private function rollbackTransaction(): void
    {
        DB::rollBack();
    }
}
