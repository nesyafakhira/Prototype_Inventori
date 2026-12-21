<?php

declare(strict_types=1);

use App\Models\AkunPengguna;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\DataBarang;
use App\Services\LaporanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

function siapkanDataLaporan(): void
{
    DataBarang::factory()->create([
        'kode_barang' => 'PLM-001',
        'nama_barang' => 'Oli Mesin 10W-40',
        'kategori' => 'Pelumas',
        'satuan' => 'botol',
        'jumlah_stok' => 20,
        'stok_minimum' => 5,
    ]);
    DataBarang::factory()->create([
        'kode_barang' => 'PLM-002',
        'nama_barang' => 'Oli Gardan',
        'kategori' => 'Pelumas',
        'satuan' => 'botol',
        'jumlah_stok' => 5,
        'stok_minimum' => 10,
    ]);
    DataBarang::factory()->create([
        'kode_barang' => 'REM-002',
        'nama_barang' => 'Minyak Rem',
        'kategori' => 'Rem',
        'satuan' => 'botol',
        'jumlah_stok' => 0,
        'stok_minimum' => 8,
    ]);

    BarangMasuk::factory()->create([
        'tanggal' => '2026-11-30',
        'kode_barang' => 'PLM-001',
        'jumlah' => 100,
        'nama_pemasok' => 'CV Luar Periode',
        'no_surat_jalan' => 'SJ-LUAR',
    ]);
    BarangMasuk::factory()->create([
        'tanggal' => '2026-12-02',
        'kode_barang' => 'PLM-001',
        'jumlah' => 10,
        'nama_pemasok' => 'CV Sumber Jaya',
        'no_surat_jalan' => 'SJ-001',
    ]);
    BarangMasuk::factory()->create([
        'tanggal' => '2026-12-15',
        'kode_barang' => 'PLM-002',
        'jumlah' => 5,
        'nama_pemasok' => 'CV Maju Bersama',
        'no_surat_jalan' => 'SJ-002',
    ]);

    BarangKeluar::factory()->create([
        'tanggal' => '2026-12-03',
        'kode_barang' => 'PLM-001',
        'jumlah' => 4,
        'nama_peminta' => 'Budi Santoso',
    ]);
    BarangKeluar::factory()->create([
        'tanggal' => '2026-12-20',
        'kode_barang' => 'PLM-002',
        'jumlah' => 2,
        'nama_peminta' => 'Budi Santoso',
    ]);
    BarangKeluar::factory()->create([
        'tanggal' => '2027-01-01',
        'kode_barang' => 'PLM-001',
        'jumlah' => 7,
        'nama_peminta' => 'Di Luar Periode',
    ]);
}

it('menyusun rekap mutasi, peringatan, detail, dan total laporan per periode', function (): void {
    siapkanDataLaporan();

    $laporan = app(LaporanService::class)->susun('2026-12-01', '2026-12-31');

    $baris = collect($laporan['baris'])->keyBy(static fn (array $baris): string => $baris['barang']->kode_barang);

    expect($laporan['periode'])->toBe([
        'tanggal_awal' => '2026-12-01',
        'tanggal_akhir' => '2026-12-31',
    ])
        ->and($baris)->toHaveCount(3)
        ->and($baris['PLM-001']['total_masuk'])->toBe(10)
        ->and($baris['PLM-001']['total_keluar'])->toBe(4)
        ->and($baris['PLM-001']['stok_akhir'])->toBe(20)
        ->and($baris['PLM-001']['status']->label())->toBe('Aman')
        ->and($baris['PLM-002']['total_masuk'])->toBe(5)
        ->and($baris['PLM-002']['total_keluar'])->toBe(2)
        ->and($baris['REM-002']['total_masuk'])->toBe(0)
        ->and($baris['REM-002']['total_keluar'])->toBe(0)
        ->and($laporan['total'])->toBe([
            'transaksi_masuk' => 2,
            'transaksi_keluar' => 2,
            'unit_masuk' => 15,
            'unit_keluar' => 6,
            'stok' => 25,
        ])
        ->and($laporan['peringatan'])->toHaveCount(2)
        ->and($laporan['peringatan'][0]['barang']->kode_barang)->toBe('PLM-002')
        ->and($laporan['peringatan'][0]['kekurangan'])->toBe(5)
        ->and($laporan['peringatan'][0]['status']->label())->toBe('Perlu Restok')
        ->and($laporan['peringatan'][1]['barang']->kode_barang)->toBe('REM-002')
        ->and($laporan['peringatan'][1]['kekurangan'])->toBe(8)
        ->and($laporan['peringatan'][1]['status']->label())->toBe('Habis')
        ->and($laporan['detail_masuk'])->toHaveCount(2)
        ->and($laporan['detail_keluar'])->toHaveCount(2);
});

it('menampilkan halaman laporan dengan periode, rekap, peringatan, dan rincian', function (): void {
    $kepala = AkunPengguna::factory()->kepalaGudang()->create(['nama_lengkap' => 'Citra Lestari']);
    siapkanDataLaporan();

    $this->actingAs($kepala)
        ->get(route('laporan.index', [
            'tanggal_awal' => '2026-12-01',
            'tanggal_akhir' => '2026-12-31',
        ]))
        ->assertOk()
        ->assertSee('Laporan Stok dan Mutasi')
        ->assertSee('01-12-2026')
        ->assertSee('31-12-2026')
        ->assertSee('Citra Lestari')
        ->assertSee('Total transaksi periode:')
        ->assertSee('2 barang masuk dan')
        ->assertSee('2 barang keluar.')
        ->assertSee('CV Sumber Jaya')
        ->assertSee('SJ-001')
        ->assertSee('CV Maju Bersama')
        ->assertSee('Budi Santoso')
        ->assertDontSee('CV Luar Periode')
        ->assertDontSee('SJ-LUAR')
        ->assertDontSee('Di Luar Periode')
        ->assertSee('Perlu Restok')
        ->assertSee('Habis')
        ->assertSee('Aman')
        ->assertSee('kartu-ringkasan', false);
});

it('memakai default awal bulan berjalan sampai hari ini saat query kosong', function (): void {
    $kepala = AkunPengguna::factory()->kepalaGudang()->create();
    $this->travelTo(Carbon::parse('2026-12-21 10:00:00'));

    DataBarang::factory()->create(['kode_barang' => 'PLM-001', 'nama_barang' => 'Oli Mesin 10W-40', 'jumlah_stok' => 20, 'stok_minimum' => 5]);
    BarangMasuk::factory()->create([
        'tanggal' => '2026-11-30',
        'kode_barang' => 'PLM-001',
        'jumlah' => 100,
        'nama_pemasok' => 'CV Bulan Lalu',
        'no_surat_jalan' => 'SJ-LALU',
    ]);
    BarangMasuk::factory()->create([
        'tanggal' => '2026-12-05',
        'kode_barang' => 'PLM-001',
        'jumlah' => 7,
        'nama_pemasok' => 'CV Bulan Ini',
        'no_surat_jalan' => 'SJ-KINI',
    ]);

    $this->actingAs($kepala)
        ->get(route('laporan.index'))
        ->assertOk()
        ->assertSee('01-12-2026')
        ->assertSee('21-12-2026')
        ->assertSee('CV Bulan Ini')
        ->assertDontSee('CV Bulan Lalu')
        ->assertViewHas('laporan', static fn (array $laporan): bool => $laporan['periode'] === [
            'tanggal_awal' => '2026-12-01',
            'tanggal_akhir' => '2026-12-21',
        ]);
});

it('menampilkan pesan kosong saat tidak ada mutasi pada periode', function (): void {
    $kepala = AkunPengguna::factory()->kepalaGudang()->create();
    DataBarang::factory()->create(['kode_barang' => 'PLM-001', 'nama_barang' => 'Oli Mesin 10W-40', 'jumlah_stok' => 20, 'stok_minimum' => 5]);

    $this->actingAs($kepala)
        ->get(route('laporan.index', [
            'tanggal_awal' => '2026-12-01',
            'tanggal_akhir' => '2026-12-31',
        ]))
        ->assertOk()
        ->assertSee('Tidak ada transaksi barang masuk maupun keluar pada periode ini.')
        ->assertSee('Tidak ada transaksi barang masuk pada periode ini.')
        ->assertSee('Tidak ada transaksi barang keluar pada periode ini.')
        ->assertSee('Tidak ada barang yang mencapai batas stok minimum.');
});

it('mendukung mode cetak dengan layout cetak', function (): void {
    $kepala = AkunPengguna::factory()->kepalaGudang()->create(['nama_lengkap' => 'Citra Lestari']);
    siapkanDataLaporan();

    $this->actingAs($kepala)
        ->get(route('laporan.index', [
            'tanggal_awal' => '2026-12-01',
            'tanggal_akhir' => '2026-12-31',
            'cetak' => 1,
        ]))
        ->assertOk()
        ->assertSee('Cetak Laporan')
        ->assertSee('window.print()', false)
        ->assertSee('Kembali')
        ->assertSee('Laporan Stok dan Mutasi Barang')
        ->assertDontSee('Periode Laporan')
        ->assertDontSee('<nav class="navbar', false);
});

it('menyediakan tautan mode cetak dari halaman laporan biasa', function (): void {
    $kepala = AkunPengguna::factory()->kepalaGudang()->create();
    DataBarang::factory()->create(['kode_barang' => 'PLM-001', 'nama_barang' => 'Oli Mesin 10W-40', 'jumlah_stok' => 20, 'stok_minimum' => 5]);

    $this->actingAs($kepala)
        ->get(route('laporan.index', [
            'tanggal_awal' => '2026-12-01',
            'tanggal_akhir' => '2026-12-31',
        ]))
        ->assertOk()
        ->assertSee('Periode Laporan')
        ->assertSee('cetak=1', false)
        ->assertSee('tanggal_awal=2026-12-01&amp;tanggal_akhir=2026-12-31&amp;cetak=1', false);
});

it('memvalidasi periode laporan dengan pesan Indonesia', function (array $query, string $kolom, string $pesan): void {
    $kepala = AkunPengguna::factory()->kepalaGudang()->create();

    $this->actingAs($kepala)
        ->from(route('laporan.index'))
        ->get(route('laporan.index', $query))
        ->assertRedirect(route('laporan.index'))
        ->assertSessionHasErrors([$kolom => $pesan]);
})->with([
    'tanggal awal wajib' => [['tanggal_awal' => '', 'tanggal_akhir' => '2026-12-10'], 'tanggal_awal', 'Tanggal awal wajib diisi.'],
    'tanggal awal format salah' => [['tanggal_awal' => '2026-02-30', 'tanggal_akhir' => '2026-12-10'], 'tanggal_awal', 'Format tanggal awal tidak valid.'],
    'tanggal akhir format salah' => [['tanggal_awal' => '2026-12-01', 'tanggal_akhir' => '2026-13-01'], 'tanggal_akhir', 'Format tanggal akhir tidak valid.'],
    'tanggal akhir sebelum awal' => [['tanggal_awal' => '2026-12-10', 'tanggal_akhir' => '2026-12-01'], 'tanggal_akhir', 'Periode tidak valid: tanggal akhir harus sama dengan atau setelah tanggal awal.'],
    'tanggal akhir wajib' => [['tanggal_awal' => '2026-12-01', 'tanggal_akhir' => ''], 'tanggal_akhir', 'Tanggal akhir wajib diisi.'],
]);

it('menerima periode dengan tanggal awal sama dengan tanggal akhir', function (): void {
    $kepala = AkunPengguna::factory()->kepalaGudang()->create();

    $this->actingAs($kepala)
        ->get(route('laporan.index', [
            'tanggal_awal' => '2026-12-10',
            'tanggal_akhir' => '2026-12-10',
        ]))
        ->assertOk()
        ->assertViewHas('laporan', static fn (array $laporan): bool => $laporan['periode'] === [
            'tanggal_awal' => '2026-12-10',
            'tanggal_akhir' => '2026-12-10',
        ]);
});

it('mengarahkan guest ke login dan menolak peran selain kepala gudang', function (): void {
    $this->get(route('laporan.index'))->assertRedirect(route('login'));

    $admin = AkunPengguna::factory()->adminGudang()->create();
    $this->actingAs($admin)
        ->get(route('laporan.index'))
        ->assertRedirect(route('stok.index'))
        ->assertSessionHas('danger', 'Akses ditolak: peran Admin Gudang tidak berhak membuka halaman tersebut.');

    $penjualan = AkunPengguna::factory()->bagianPenjualan()->create();
    $this->actingAs($penjualan)
        ->get(route('laporan.index'))
        ->assertRedirect(route('barang-keluar.index'))
        ->assertSessionHas('danger', 'Akses ditolak: peran Bagian Penjualan tidak berhak membuka halaman tersebut.');
});
