<?php

declare(strict_types=1);

use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\BatchStok;
use App\Models\DataBarang;
use App\Models\PemakaianBatch;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('meng-cast tanggal dan jumlah pada barang masuk serta mengaitkan ke barang', function (): void {
    $barang = DataBarang::factory()->create(['kode_barang' => 'PLM-001']);
    $masuk = BarangMasuk::factory()->create([
        'kode_barang' => 'PLM-001',
        'tanggal' => '2026-12-01',
        'jumlah' => 5,
    ]);

    expect($masuk->getKeyName())->toBe('no_transaksi_masuk')
        ->and($masuk->tanggal)->toBeInstanceOf(Carbon::class)
        ->and($masuk->tanggal->toDateString())->toBe('2026-12-01')
        ->and($masuk->jumlah)->toBe(5)
        ->and($masuk->barang->is($barang))->toBeTrue();
});

it('meng-cast tanggal dan jumlah pada barang keluar serta mengaitkan ke barang', function (): void {
    $barang = DataBarang::factory()->create(['kode_barang' => 'PLM-001']);
    $keluar = BarangKeluar::factory()->create([
        'kode_barang' => 'PLM-001',
        'tanggal' => '2026-12-02',
        'jumlah' => 3,
    ]);

    expect($keluar->getKeyName())->toBe('no_transaksi_keluar')
        ->and($keluar->tanggal)->toDateString()->toBe('2026-12-02')
        ->and($keluar->jumlah)->toBe(3)
        ->and($keluar->barang->is($barang))->toBeTrue();
});

it('menolak barang masuk dengan jumlah nol atau negatif', function (int $jumlah): void {
    $barang = DataBarang::factory()->create(['kode_barang' => 'PLM-001']);

    BarangMasuk::factory()->create([
        'kode_barang' => 'PLM-001',
        'jumlah' => $jumlah,
    ]);
})->with([0, -5])->throws(QueryException::class);

it('menolak barang keluar dengan jumlah nol atau negatif', function (int $jumlah): void {
    DataBarang::factory()->create(['kode_barang' => 'PLM-001']);

    BarangKeluar::factory()->create([
        'kode_barang' => 'PLM-001',
        'jumlah' => $jumlah,
    ]);
})->with([0, -3])->throws(QueryException::class);

it('menolak penghapusan barang yang masih dirujuk transaksi lewat FK RESTRICT', function (): void {
    DataBarang::factory()->create(['kode_barang' => 'PLM-001']);
    BarangMasuk::factory()->create(['kode_barang' => 'PLM-001']);

    DB::table('data_barang')->where('kode_barang', 'PLM-001')->delete();
})->throws(QueryException::class);

it('mengurutkan batch stok tersedia secara FIFO berdasarkan tanggal masuk lalu id', function (): void {
    DataBarang::factory()->create(['kode_barang' => 'PLM-001']);

    $batchBaru = BatchStok::factory()->create([
        'kode_barang' => 'PLM-001',
        'tanggal_masuk' => '2026-12-05',
        'jumlah_awal' => 10,
        'jumlah_sisa' => 10,
    ]);
    $batchLama = BatchStok::factory()->create([
        'kode_barang' => 'PLM-001',
        'tanggal_masuk' => '2026-12-01',
        'jumlah_awal' => 10,
        'jumlah_sisa' => 10,
    ]);
    $batchLamaKedua = BatchStok::factory()->create([
        'kode_barang' => 'PLM-001',
        'tanggal_masuk' => '2026-12-01',
        'jumlah_awal' => 10,
        'jumlah_sisa' => 10,
    ]);
    BatchStok::factory()->habis()->create([
        'kode_barang' => 'PLM-001',
        'tanggal_masuk' => '2026-11-01',
    ]);

    expect(BatchStok::query()->where('kode_barang', 'PLM-001')->tersedia()->urutFifo()->pluck('id')->all())
        ->toBe([$batchLama->id, $batchLamaKedua->id, $batchBaru->id]);
});

it('menautkan batch stok ke barang masuk dan pemakaian batch ke barang keluar', function (): void {
    DataBarang::factory()->create(['kode_barang' => 'PLM-001']);
    $masuk = BarangMasuk::factory()->create(['kode_barang' => 'PLM-001']);
    $batch = BatchStok::factory()->create([
        'kode_barang' => 'PLM-001',
        'no_transaksi_masuk' => $masuk->no_transaksi_masuk,
    ]);
    $keluar = BarangKeluar::factory()->create(['kode_barang' => 'PLM-001']);
    $pemakaian = PemakaianBatch::factory()->create([
        'no_transaksi_keluar' => $keluar->no_transaksi_keluar,
        'batch_stok_id' => $batch->id,
        'jumlah' => 2,
    ]);

    expect($batch->barangMasuk->is($masuk))->toBeTrue()
        ->and($batch->pemakaianBatch()->first()->is($pemakaian))->toBeTrue()
        ->and($pemakaian->barangKeluar->is($keluar))->toBeTrue()
        ->and($pemakaian->batchStok->is($batch))->toBeTrue();
});

it('menolak jumlah sisa batch melebihi jumlah awal lewat CHECK constraint', function (): void {
    DataBarang::factory()->create(['kode_barang' => 'PLM-001']);

    BatchStok::factory()->create([
        'kode_barang' => 'PLM-001',
        'jumlah_awal' => 5,
        'jumlah_sisa' => 6,
    ]);
})->throws(QueryException::class);
