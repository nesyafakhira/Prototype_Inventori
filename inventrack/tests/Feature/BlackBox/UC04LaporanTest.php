<?php

declare(strict_types=1);

use App\Enums\Peran;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\DataBarang;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed();
    masukSebagai(Peran::KepalaGudang);
    $this->from(route('laporan.index'))->sepertiPeramban = true;
});

/** @return array<string, string> */
function periode(string $awal, string $akhir): array
{
    return ['tanggal_awal' => $awal, 'tanggal_akhir' => $akhir];
}

it('langkah 2 hanya menampilkan formulir periode sebelum laporan diminta', function (): void {
    $this->get(route('laporan.index'))
        ->assertOk()
        ->assertSee('Periode Laporan')
        ->assertDontSee('A. Stok dan Mutasi per Barang');
});

it('T-22 menyusun total mutasi sesuai isi D2 dan D3 pada periode', function (): void {
    BarangMasuk::factory()->create(['kode_barang' => 'PLM-002', 'jumlah' => 10, 'tanggal' => '2026-11-10', 'nama_pemasok' => 'CV Dalam Periode']);
    BarangMasuk::factory()->create(['kode_barang' => 'PLM-002', 'jumlah' => 99, 'tanggal' => '2026-10-31', 'nama_pemasok' => 'CV Luar Periode']);
    BarangKeluar::factory()->create(['kode_barang' => 'KLS-001', 'jumlah' => 5, 'tanggal' => '2026-11-30']);
    BarangKeluar::factory()->create(['kode_barang' => 'KLS-001', 'jumlah' => 77, 'tanggal' => '2026-12-01']);

    $laporan = $this->get(route('laporan.hasil', periode('2026-11-01', '2026-11-30')))
        ->assertOk()
        ->assertSee('CV Dalam Periode')
        ->assertDontSee('CV Luar Periode')
        ->viewData('laporan');

    expect($laporan['total']['masuk'])->toBe(10)
        ->and($laporan['total']['keluar'])->toBe(5)
        ->and($laporan['mutasi']['masuk'])->toBe(['PLM-002' => 10])
        ->and($laporan['mutasi']['keluar'])->toBe(['KLS-001' => 5])
        ->and($laporan['restok']['daftar']->pluck('kode_barang')->all())->toBe(['FLT-002', 'PLM-002', 'REM-002', 'TRM-002']);
});

it('T-23 menolak periode terbalik dan tidak menyusun laporan', function (): void {
    $this->get(route('laporan.hasil', periode('2026-11-30', '2026-11-01')))
        ->assertSee('Periode tidak valid: tanggal akhir harus sama dengan atau setelah tanggal awal.')
        ->assertSee('value="2026-11-30"', false)
        ->assertDontSee('A. Stok dan Mutasi per Barang');
});

it('T-24 tetap menyusun laporan dengan mutasi nol bila tidak ada transaksi', function (): void {
    $laporan = $this->get(route('laporan.hasil', periode('2020-01-01', '2020-01-31')))
        ->assertSee('Tidak ada transaksi barang masuk maupun keluar pada periode ini. Mutasi bernilai nol.')
        ->assertSee('A. Stok dan Mutasi per Barang')
        ->viewData('laporan');

    expect($laporan['total']['masuk'])->toBe(0)->and($laporan['total']['keluar'])->toBe(0);
});

it('T-25 memberi keterangan bila tidak ada barang di batas minimum', function (): void {
    DataBarang::query()->update(['stok_minimum' => 0]);
    DataBarang::query()->whereKey('REM-002')->update(['jumlah_stok' => 5]);

    $this->get(route('laporan.hasil', periode(hari(0), hari(0))))->assertSee('Tidak ada barang yang mencapai batas stok minimum.');
});

it('T-33 menerima periode satu hari', function (): void {
    BarangMasuk::factory()->create(['kode_barang' => 'FLT-001', 'jumlah' => 3]);
    BarangKeluar::factory()->create(['kode_barang' => 'FLT-001', 'jumlah' => 2]);
    BarangKeluar::factory()->create(['kode_barang' => 'FLT-001', 'jumlah' => 9, 'tanggal' => hari(-1)]);

    $laporan = $this->get(route('laporan.hasil', periode(hari(0), hari(0))))->assertOk()->viewData('laporan');

    expect($laporan['total']['masuk'])->toBe(3)->and($laporan['total']['keluar'])->toBe(2);
});

it('Exc 4a menolak tanggal kosong dan format salah', function (string $awal, string $akhir, string $pesan): void {
    $this->get(route('laporan.hasil', periode($awal, $akhir)))->assertSee($pesan)->assertDontSee('A. Stok dan Mutasi per Barang');
})->with([
    ['', '2026-12-10', 'Tanggal awal wajib diisi.'],
    ['2026-12-01', '', 'Tanggal akhir wajib diisi.'],
    ['2026-02-30', '2026-12-10', 'Format tanggal awal tidak valid.'],
    ['2026-12-01', '2026-13-01', 'Format tanggal akhir tidak valid.'],
]);

it('Alt 10a menyiapkan laporan A4 tanpa menu dan membuka dialog cetak', function (): void {
    $this->get(route('laporan.cetak', periode(hari(0), hari(0))))
        ->assertOk()
        ->assertSee('A. Stok dan Mutasi per Barang')
        ->assertSee('window.print()', false)
        ->assertDontSee('Navigasi utama');

    // Tampilan layar sesudahnya tidak ikut memakai format cetak.
    $this->get(route('laporan.hasil', periode(hari(0), hari(0))))->assertSee('Navigasi utama');
});
