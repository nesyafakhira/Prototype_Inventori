<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Boundaries\FormKeluar;
use App\Models\BarangKeluar;
use App\Models\BatchStok;
use App\Models\DataBarang;
use App\Models\PemakaianBatch;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use RuntimeException;
use Throwable;

/** «control» UC-02 Kelola Barang Keluar. */
class KeluarController
{
    private const PESAN_GAGAL = 'Transaksi gagal disimpan karena kesalahan sistem. Tidak ada data maupun stok yang berubah.';

    private MessageBag $pesan;

    public function __construct(
        private readonly DataBarang $m_DataBarang,
        private readonly BarangKeluar $m_BarangKeluar,
        private readonly StokMinimumController $m_StokMinimum,
        private readonly BatchStok $m_BatchStok,
        private readonly PemakaianBatch $m_PemakaianBatch,
        private readonly FormKeluar $formKeluar,
    ) {
        $this->pesan = new MessageBag;
    }

    public function siapkanForm(): void
    {
        $this->formKeluar->tampilkanForm(
            $this->m_DataBarang->ambilDaftarBarang(),
            $this->ambilPemintaSesi(),
            $this->m_BarangKeluar->ambilRiwayat(),
        );
    }

    /** @param  array<string, string>  $data */
    public function prosesPermintaan(array $data): void
    {
        // Nama peminta selalu dari akun yang login; kiriman formulir tidak pernah dipakai.
        $data['nama_peminta'] = $this->ambilPemintaSesi();

        if (! $this->validasiPermintaan($data)) {
            $this->formKeluar->tampilkanPesanValidasi($this->pesan);

            return;
        }

        $kode = $data['kode_barang'];
        $jumlah = (int) $data['jumlah'];

        $this->beginTransaction();

        try {
            $jumlahStok = $this->m_DataBarang->kunciStok($kode);
        } catch (Throwable $galat) {
            $this->rollbackTransaction();
            report($galat);
            $this->formKeluar->tampilkanPesanGagal(self::PESAN_GAGAL);

            return;
        }

        if ($jumlah > $jumlahStok) {
            $this->rollbackTransaction();
            $this->formKeluar->tampilkanDitolak($jumlahStok);

            return;
        }

        try {
            $noTransaksi = $this->m_BarangKeluar->simpanTransaksi($data);
            $this->alokasikanBatch($noTransaksi, $kode, $jumlah);
            $sisaStok = $this->m_DataBarang->kurangiStok($kode, $jumlah);
            $this->commitTransaction();
        } catch (Throwable $galat) {
            $this->rollbackTransaction();
            report($galat);
            $this->formKeluar->tampilkanPesanGagal(self::PESAN_GAGAL);

            return;
        }

        $this->formKeluar->tampilkanDisetujui($noTransaksi, $sisaStok, $this->m_StokMinimum->cekStatusStok($kode));
    }

    private function ambilPemintaSesi(): string
    {
        return (string) Auth::user()?->nama_lengkap;
    }

    /**
     * BR-02 sampai BR-04.
     *
     * @param  array<string, string>  $data
     */
    private function validasiPermintaan(array $data): bool
    {
        $this->pesan = Validator::make($data, [
            'tanggal' => ['bail', 'required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'kode_barang' => ['required'],
            'jumlah' => ['bail', 'required', 'integer', 'min:1', 'max:2147483647'],
            'nama_peminta' => ['required'],
        ], ['kode_barang.required' => 'Pilih barang yang diminta.'])->errors();

        if ($data['kode_barang'] !== '' && ! $this->m_DataBarang->cekTerdaftar($data['kode_barang'])) {
            $this->pesan->add('kode_barang', 'Barang tidak terdaftar di data barang.');
        }

        return $this->pesan->isEmpty();
    }

    /**
     * BR-12: mengambil stok dari batch sesuai urutan FIFO dan mencatat batch yang dipakai.
     * Batch yang sudah kedaluwarsa tidak pernah ikut diambil (BR-14).
     */
    private function alokasikanBatch(int $noTransaksi, string $kode, int $jumlah): void
    {
        $belumTerpenuhi = $jumlah;

        foreach ($this->m_BatchStok->kunciBatchLayak($kode) as $batch) {
            if ($belumTerpenuhi === 0) {
                break;
            }

            $diambil = min($belumTerpenuhi, $batch->jumlah_sisa);

            $this->m_BatchStok->kurangiSisa($batch->id_batch, $diambil);
            $this->m_PemakaianBatch->simpanPemakaian($noTransaksi, $batch->id_batch, $diambil);

            $belumTerpenuhi -= $diambil;
        }

        if ($belumTerpenuhi > 0) {
            throw new RuntimeException('Batch stok '.$kode.' tidak mencukupi.');
        }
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
