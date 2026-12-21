<?php

declare(strict_types=1);

use App\Enums\StatusStok;
use App\Models\AkunPengguna;
use App\Models\BarangKeluar;
use App\Models\BatchStok;
use App\Models\DataBarang;
use App\Models\PemakaianBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function siapkanBarangKeluarDenganBatch(string $kodeBarang = 'PLM-001', int $stok = 10, int $minimum = 5): DataBarang
{
    $barang = DataBarang::factory()->create([
        'kode_barang' => $kodeBarang,
        'nama_barang' => 'Oli Mesin 10W-40',
        'kategori' => 'Pelumas',
        'satuan' => 'botol',
        'jumlah_stok' => $stok,
        'stok_minimum' => $minimum,
    ]);

    if ($stok > 0) {
        BatchStok::factory()->create([
            'kode_barang' => $kodeBarang,
            'no_transaksi_masuk' => null,
            'tanggal_masuk' => '2026-12-01',
            'jumlah_awal' => $stok,
            'jumlah_sisa' => $stok,
        ]);
    }

    return $barang;
}

it('menampilkan halaman barang keluar dengan nama peminta dari akun login', function (): void {
    $penjualan = AkunPengguna::factory()->bagianPenjualan()->create(['nama_lengkap' => 'Budi Santoso']);
    siapkanBarangKeluarDenganBatch();
    BarangKeluar::factory()->create([
        'kode_barang' => 'PLM-001',
        'tanggal' => '2026-12-10',
        'jumlah' => 2,
        'nama_peminta' => 'Budi Santoso',
    ]);

    $this->actingAs($penjualan)
        ->get(route('barang-keluar.index'))
        ->assertOk()
        ->assertSee('Formulir Permintaan Barang')
        ->assertSee('PLM-001')
        ->assertSee('Oli Mesin 10W-40')
        ->assertSee('Budi Santoso')
        ->assertSee('action="'.route('barang-keluar.store').'"', false)
        ->assertSee('name="_token"', false);
});

it('memproses barang keluar dan selalu memakai nama peminta dari akun login', function (): void {
    $penjualan = AkunPengguna::factory()->bagianPenjualan()->create(['nama_lengkap' => 'Budi Santoso']);
    $barang = siapkanBarangKeluarDenganBatch();

    $response = $this->actingAs($penjualan)->post(route('barang-keluar.store'), [
        'tanggal' => now()->toDateString(),
        'kode_barang' => 'PLM-001',
        'jumlah' => 3,
        'nama_peminta' => 'Nama Palsu Dari Formulir',
    ]);

    $response->assertRedirect(route('barang-keluar.index'))
        ->assertSessionMissing('warning');

    $keluar = BarangKeluar::query()->sole();
    $batch = BatchStok::query()->sole();
    $pemakaian = PemakaianBatch::query()->sole();

    $response->assertSessionHas(
        'success',
        sprintf(
            'Disetujui: barang keluar No. %d tercatat. Stok PLM-001 berkurang 3, sisa 7.',
            $keluar->no_transaksi_keluar,
        ),
    );

    expect($keluar->nama_peminta)->toBe('Budi Santoso')
        ->and($keluar->tanggal->toDateString())->toBe(now()->toDateString())
        ->and($keluar->jumlah)->toBe(3)
        ->and($batch->jumlah_sisa)->toBe(7)
        ->and($pemakaian->no_transaksi_keluar)->toBe($keluar->no_transaksi_keluar)
        ->and($pemakaian->batch_stok_id)->toBe($batch->id)
        ->and($pemakaian->jumlah)->toBe(3)
        ->and($barang->fresh()->jumlah_stok)->toBe(7)
        ->and((int) BatchStok::query()->sum('jumlah_sisa'))->toBe($barang->fresh()->jumlah_stok);
});

it('memberi peringatan saat stok setelah keluar menjadi perlu restok atau habis', function (int $jumlah, int $sisaStok, StatusStok $status): void {
    $penjualan = AkunPengguna::factory()->bagianPenjualan()->create(['nama_lengkap' => 'Budi Santoso']);
    $barang = siapkanBarangKeluarDenganBatch();

    $response = $this->actingAs($penjualan)->post(route('barang-keluar.store'), [
        'tanggal' => now()->toDateString(),
        'kode_barang' => 'PLM-001',
        'jumlah' => $jumlah,
    ]);

    $response->assertRedirect(route('barang-keluar.index'))
        ->assertSessionMissing('success');

    $keluar = BarangKeluar::query()->sole();

    $response->assertSessionHas(
        'warning',
        sprintf(
            'Disetujui: barang keluar No. %d tercatat. Stok PLM-001 berkurang %d, sisa %d. '
            .'Stok barang ini sekarang berada pada atau di bawah batas minimum dan perlu restok.',
            $keluar->no_transaksi_keluar,
            $jumlah,
            $sisaStok,
        ),
    );

    expect($barang->fresh()->jumlah_stok)->toBe($sisaStok)
        ->and($barang->fresh()->statusStok())->toBe($status)
        ->and((int) BatchStok::query()->sum('jumlah_sisa'))->toBe($sisaStok);
})->with([
    'mencapai minimum' => [5, 5, StatusStok::PerluRestok],
    'habis' => [10, 0, StatusStok::Habis],
]);

it('menolak barang keluar saat stok kurang tanpa perubahan dan tanpa transaksi menggantung', function (): void {
    $penjualan = AkunPengguna::factory()->bagianPenjualan()->create(['nama_lengkap' => 'Budi Santoso']);
    $barang = siapkanBarangKeluarDenganBatch(stok: 5, minimum: 5);
    $levelTransaksiAwal = DB::transactionLevel();

    $response = $this->actingAs($penjualan)->post(route('barang-keluar.store'), [
        'tanggal' => now()->toDateString(),
        'kode_barang' => 'PLM-001',
        'jumlah' => 6,
    ]);

    $response->assertRedirect(route('barang-keluar.index'))
        ->assertSessionHas(
            'danger',
            'Ditolak: stok tidak cukup. Diminta 6, stok tersedia 5. Stok tidak berubah.',
        )
        ->assertSessionHasInput('jumlah', '6');

    expect(BarangKeluar::query()->count())->toBe(0)
        ->and(PemakaianBatch::query()->count())->toBe(0)
        ->and(BatchStok::query()->sole()->jumlah_sisa)->toBe(5)
        ->and($barang->fresh()->jumlah_stok)->toBe(5)
        ->and(DB::transactionLevel())->toBe($levelTransaksiAwal);
});

it('memvalidasi input barang keluar dengan pesan Indonesia', function (array $override, string $kolom, string $pesan): void {
    $penjualan = AkunPengguna::factory()->bagianPenjualan()->create(['nama_lengkap' => 'Budi Santoso']);
    $barang = siapkanBarangKeluarDenganBatch();

    $pengiriman = array_merge([
        'tanggal' => now()->toDateString(),
        'kode_barang' => 'PLM-001',
        'jumlah' => 2,
    ], $override);

    $this->actingAs($penjualan)
        ->from(route('barang-keluar.index'))
        ->post(route('barang-keluar.store'), $pengiriman)
        ->assertRedirect(route('barang-keluar.index'))
        ->assertSessionHasErrors([$kolom => $pesan]);

    expect(BarangKeluar::query()->count())->toBe(0)
        ->and(PemakaianBatch::query()->count())->toBe(0)
        ->and($barang->fresh()->jumlah_stok)->toBe(10);
})->with([
    'tanggal wajib' => [['tanggal' => ''], 'tanggal', 'Tanggal wajib diisi.'],
    'tanggal format' => [['tanggal' => '10-12-2026'], 'tanggal', 'Format tanggal tidak valid.'],
    'tanggal kalender tidak ada' => [['tanggal' => '2026-02-30'], 'tanggal', 'Format tanggal tidak valid.'],
    'tanggal masa depan' => [['tanggal' => now()->addDay()->toDateString()], 'tanggal', 'Tanggal tidak boleh melebihi hari ini.'],
    'kode barang wajib' => [['kode_barang' => ''], 'kode_barang', 'Pilih barang yang diminta.'],
    'kode barang tidak terdaftar' => [['kode_barang' => 'XXX-999'], 'kode_barang', 'Barang tidak terdaftar di data barang.'],
    'jumlah wajib' => [['jumlah' => ''], 'jumlah', 'Jumlah wajib diisi.'],
    'jumlah nol' => [['jumlah' => 0], 'jumlah', 'Jumlah harus lebih dari nol.'],
    'jumlah negatif' => [['jumlah' => -2], 'jumlah', 'Jumlah harus lebih dari nol.'],
    'jumlah bukan angka' => [['jumlah' => 'abc'], 'jumlah', 'Jumlah harus berupa bilangan bulat.'],
    'jumlah terlalu besar' => [['jumlah' => 2147483648], 'jumlah', 'Jumlah terlalu besar.'],
]);

it('mengabaikan nama_peminta kiriman formulir saat validasi', function (): void {
    $penjualan = AkunPengguna::factory()->bagianPenjualan()->create(['nama_lengkap' => 'Budi Santoso']);
    siapkanBarangKeluarDenganBatch();

    $this->actingAs($penjualan)
        ->from(route('barang-keluar.index'))
        ->post(route('barang-keluar.store'), [
            'nama_peminta' => 'Nama Palsu',
        ])
        ->assertRedirect(route('barang-keluar.index'))
        ->assertSessionHasErrors(['tanggal', 'kode_barang', 'jumlah']);

    expect(BarangKeluar::query()->count())->toBe(0);
});

it('mengarahkan guest ke login dan menolak admin gudang di barang keluar', function (): void {
    $admin = AkunPengguna::factory()->adminGudang()->create();

    $this->get(route('barang-keluar.index'))->assertRedirect(route('login'));
    $this->post(route('barang-keluar.store'), [])->assertRedirect(route('login'));

    $this->actingAs($admin)
        ->post(route('barang-keluar.store'), [
            'tanggal' => now()->toDateString(),
            'kode_barang' => 'PLM-001',
            'jumlah' => 1,
        ])
        ->assertRedirect(route('stok.index'))
        ->assertSessionHas(
            'danger',
            'Akses ditolak: peran Admin Gudang tidak berhak membuka halaman tersebut.',
        );
});
