<?php

declare(strict_types=1);

namespace App\Boundaries;

use App\Http\Controllers\StokController;
use App\Models\DataBarang;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

/** «boundary» UC-03 Pantau Stok. */
class HalamanStok extends Boundary
{
    /** @var array{cari: string, status: string} */
    private array $kriteria = ['cari' => '', 'status' => ''];

    protected function argumen(string $operasi, Request $permintaan): array
    {
        return match ($operasi) {
            'pantauStok' => [[
                'cari' => mb_substr($this->teks($permintaan, 'cari'), 0, 100),
                'status' => $this->teks($permintaan, 'status'),
            ]],
            default => [],
        };
    }

    /** Halaman dibuka dengan kriteria kosong (langkah 1 UC-03). */
    public function bukaHalamanStok(): void
    {
        $this->pantauStok(['cari' => '', 'status' => '']);
    }

    /**
     * @param  Collection<int, DataBarang>  $daftarBarang
     * @param  array<string, int>  $ringkasan
     */
    public function tampilkanStok(Collection $daftarBarang, array $ringkasan): void
    {
        $this->tampilkanHalaman(compact('daftarBarang', 'ringkasan'));
    }

    public function tampilkanTidakDitemukan(string $pesan): void
    {
        $this->tampilkanHalaman(compact('pesan'));
    }

    public function tampilkanKoneksiGagal(string $pesan): void
    {
        $this->tampilkan(response()->view('errors.koneksi', compact('pesan'), 500));
    }

    /** @param  array{cari: string, status: string}  $kriteria */
    public function pantauStok(array $kriteria): void
    {
        $this->kriteria = $kriteria;

        app(StokController::class)->ambilDataStok($kriteria);
    }

    /**
     * Pencarian langsung (stok-cari.js) hanya memuat bagian hasil, bukan seluruh halaman.
     *
     * @param  array<string, mixed>  $isi
     */
    private function tampilkanHalaman(array $isi): void
    {
        $this->tampilkan(view(
            request()->boolean('sebagian') ? 'stok._hasil' : 'stok.index',
            $isi + ['kriteria' => $this->kriteria],
        ));
    }
}
