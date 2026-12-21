<?php

declare(strict_types=1);

namespace App\Boundaries;

use App\Http\Controllers\LaporanController;
use Illuminate\Http\Request;
use Illuminate\Support\MessageBag;

/** «boundary» UC-04 Buat Laporan Stok dan Mutasi. */
class HalamanLaporan extends Boundary
{
    private string $tataLetak = 'layouts.app';

    /** @var array{tanggal_awal: string, tanggal_akhir: string} */
    private array $periode = ['tanggal_awal' => '', 'tanggal_akhir' => ''];

    protected function argumen(string $operasi, Request $permintaan): array
    {
        return match ($operasi) {
            'mintaLaporan' => [
                $this->teks($permintaan, 'tanggal_awal'),
                $this->teks($permintaan, 'tanggal_akhir'),
            ],
            default => [],
        };
    }

    /** Hanya formulir periode; laporan baru disusun setelah diminta (langkah 2 UC-04). */
    public function bukaHalamanLaporan(): void
    {
        $this->tampilkan(view('laporan.index', [
            'periode' => [
                'tanggal_awal' => now()->startOfMonth()->toDateString(),
                'tanggal_akhir' => now()->toDateString(),
            ],
        ]));
    }

    public function mintaLaporan(string $tglAwal, string $tglAkhir): void
    {
        $this->tataLetak = 'layouts.app';
        $this->kirimPeriode($tglAwal, $tglAkhir);
    }

    public function tampilkanPesanPeriode(MessageBag $pesan): void
    {
        $this->tampilkan(redirect()->route('laporan.index')->withErrors($pesan)->withInput($this->periode));
    }

    /** @param  array<string, mixed>  $laporan */
    public function tampilkanLaporan(array $laporan): void
    {
        $this->tampilkan(view('laporan.hasil', [
            'laporan' => $laporan,
            'periode' => $this->periode,
            'tataLetak' => $this->tataLetak,
            'cetak' => $this->tataLetak === 'layouts.print',
        ]));
    }

    public function cetakLaporan(): void
    {
        $this->siapkanFormatA4();
        $this->kirimPeriode(
            $this->teks(request(), 'tanggal_awal'),
            $this->teks(request(), 'tanggal_akhir'),
        );
    }

    private function siapkanFormatA4(): void
    {
        $this->tataLetak = 'layouts.print';
    }

    private function kirimPeriode(string $tglAwal, string $tglAkhir): void
    {
        $this->periode = ['tanggal_awal' => $tglAwal, 'tanggal_akhir' => $tglAkhir];

        app(LaporanController::class)->buatLaporan($tglAwal, $tglAkhir);
    }
}
