<?php

declare(strict_types=1);

namespace App\Boundaries;

use App\Enums\StatusStok;
use App\Http\Controllers\KeluarController;
use App\Models\BarangKeluar;
use App\Models\DataBarang;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\MessageBag;

/** «boundary» UC-02 Kelola Barang Keluar. */
class FormKeluar extends Boundary
{
    /** @var array<string, string> isian terakhir yang diajukan Bagian Penjualan */
    private array $data = [];

    protected function argumen(string $operasi, Request $permintaan): array
    {
        return match ($operasi) {
            'ajukanPermintaan' => [$this->kumpulanTeks($permintaan, ['tanggal', 'kode_barang', 'jumlah'])],
            default => [],
        };
    }

    public function bukaFormKeluar(): void
    {
        app(KeluarController::class)->siapkanForm();
    }

    /**
     * @param  Collection<int, DataBarang>  $daftarBarang
     * @param  LengthAwarePaginator<int, BarangKeluar>  $riwayat
     */
    public function tampilkanForm(Collection $daftarBarang, string $namaPeminta, LengthAwarePaginator $riwayat): void
    {
        $this->tampilkan(view('barang-keluar.index', compact('daftarBarang', 'namaPeminta', 'riwayat')));
    }

    /** @param  array<string, string>  $data */
    public function ajukanPermintaan(array $data): void
    {
        $this->data = $data;

        app(KeluarController::class)->prosesPermintaan($data);
    }

    public function tampilkanPesanValidasi(MessageBag $pesan): void
    {
        $this->tampilkan(redirect()->route('barang-keluar.index')->withErrors($pesan)->withInput($this->data));
    }

    public function tampilkanDisetujui(int $noTransaksi, int $sisaStok, StatusStok $statusStok): void
    {
        $pesan = sprintf(
            'Disetujui: barang keluar No. %d tercatat. Stok %s berkurang %d, sisa %d.',
            $noTransaksi,
            $this->data['kode_barang'],
            (int) $this->data['jumlah'],
            $sisaStok,
        );

        if ($statusStok !== StatusStok::Aman) {
            $pesan .= sprintf(' Status stok sekarang: %s. Barang ini perlu direstok.', $statusStok->label());
        }

        $this->tampilkan(
            redirect()->route('barang-keluar.index')
                ->with($statusStok === StatusStok::Aman ? 'success' : 'warning', $pesan),
        );
    }

    public function tampilkanPesanGagal(string $pesan): void
    {
        $this->tampilkan(redirect()->route('barang-keluar.index')->with('danger', $pesan)->withInput($this->data));
    }

    public function tampilkanDitolak(int $jumlahStok): void
    {
        $this->tampilkanPesanGagal(sprintf(
            'Ditolak: stok tidak cukup. Diminta %d, stok tersedia %d. Stok tidak berubah.',
            (int) $this->data['jumlah'],
            $jumlahStok,
        ));
    }
}
