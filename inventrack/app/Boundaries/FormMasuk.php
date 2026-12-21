<?php

declare(strict_types=1);

namespace App\Boundaries;

use App\Http\Controllers\MasukController;
use App\Models\BarangMasuk;
use App\Models\DataBarang;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\MessageBag;

/** «boundary» UC-01 Kelola Barang Masuk. */
class FormMasuk extends Boundary
{
    /** @var array<string, string> isian terakhir yang dikirim Admin Gudang */
    private array $data = [];

    protected function argumen(string $operasi, Request $permintaan): array
    {
        return match ($operasi) {
            'isiForm' => [$this->kumpulanTeks($permintaan, [
                'tanggal', 'kode_barang', 'jumlah', 'tanggal_kedaluwarsa',
                'nama_pemasok', 'no_surat_jalan', 'hasil_pemeriksaan',
            ])],
            'bukaBPB' => [(int) $permintaan->route('noTransaksi')],
            default => [],
        };
    }

    public function bukaFormMasuk(): void
    {
        app(MasukController::class)->siapkanForm();
    }

    /**
     * @param  Collection<int, DataBarang>  $daftarBarang
     * @param  LengthAwarePaginator<int, BarangMasuk>  $riwayat
     */
    public function tampilkanForm(Collection $daftarBarang, LengthAwarePaginator $riwayat): void
    {
        $this->tampilkan(view('barang-masuk.index', compact('daftarBarang', 'riwayat')));
    }

    /** @param  array<string, string>  $data */
    public function isiForm(array $data): void
    {
        $this->data = $data;

        app(MasukController::class)->prosesPenerimaan($data);
    }

    public function tampilkanPesanValidasi(MessageBag $pesan): void
    {
        $this->tampilkan(redirect()->route('barang-masuk.index')->withErrors($pesan)->withInput($this->data));
    }

    public function tampilkanBerhasil(int $noTransaksi): void
    {
        $this->tampilkan(
            redirect()->route('barang-masuk.index')
                ->with('success', sprintf(
                    'Barang masuk No. %d berhasil dicatat. Stok %s bertambah %d.',
                    $noTransaksi,
                    $this->data['kode_barang'],
                    (int) $this->data['jumlah'],
                ))
                ->with('tautan', [
                    'label' => 'Cetak bukti penerimaan',
                    'url' => route('barang-masuk.bukti', $noTransaksi),
                ]),
        );
    }

    public function bukaBPB(int $noTransaksi): void
    {
        app(MasukController::class)->ambilBPB($noTransaksi);
    }

    public function tampilkanBPB(BarangMasuk $dataTransaksi): void
    {
        $this->tampilkan(view('barang-masuk.bukti', [
            'transaksi' => $dataTransaksi,
            'nomorBukti' => $dataTransaksi->nomorBukti(),
            'cetak' => request()->routeIs('barang-masuk.cetak'),
        ]));
    }

    /** Membuka BPB pada tampilan A4 yang langsung memunculkan dialog cetak. */
    public function cetakBPB(): void
    {
        $this->bukaBPB((int) request()->route('noTransaksi'));
    }

    public function tampilkanPesanGagal(string $pesan): void
    {
        $this->tampilkan(redirect()->route('barang-masuk.index')->with('danger', $pesan)->withInput($this->data));
    }

    public function tampilkanPenolakan(string $pesan): void
    {
        $this->tampilkan(redirect()->route('barang-masuk.index')->with('danger', $pesan));
    }
}
