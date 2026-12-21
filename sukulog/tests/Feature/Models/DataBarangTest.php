<?php

declare(strict_types=1);

use App\Enums\StatusStok;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\BatchStok;
use App\Models\DataBarang;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('menggunakan primary key string kode_barang yang tidak auto-increment', function (): void {
    $barang = new DataBarang;

    expect($barang->getTable())->toBe('data_barang')
        ->and($barang->getKeyName())->toBe('kode_barang')
        ->and($barang->incrementing)->toBeFalse()
        ->and($barang->getKeyType())->toBe('string');
});

it('meng-cast stok menjadi integer dan menghitung status stok', function (): void {
    $aman = DataBarang::factory()->create(['jumlah_stok' => 20, 'stok_minimum' => 10]);
    $restok = DataBarang::factory()->create(['jumlah_stok' => 10, 'stok_minimum' => 10]);
    $habis = DataBarang::factory()->habis()->create(['stok_minimum' => 10]);

    expect($aman->jumlah_stok)->toBeInt()
        ->and($aman->statusStok())->toBe(StatusStok::Aman)
        ->and($restok->statusStok())->toBe(StatusStok::PerluRestok)
        ->and($habis->statusStok())->toBe(StatusStok::Habis);
});

it('memfilter daftar barang dengan scope cari', function (): void {
    DataBarang::factory()->create(['kode_barang' => 'PLM-001', 'nama_barang' => 'Oli Mesin', 'kategori' => 'Pelumas']);
    DataBarang::factory()->create(['kode_barang' => 'FLT-001', 'nama_barang' => 'Filter Udara', 'kategori' => 'Filter']);

    expect(DataBarang::query()->cari('oli')->pluck('kode_barang')->all())->toBe(['PLM-001'])
        ->and(DataBarang::query()->cari('Filter')->pluck('kode_barang')->all())->toBe(['FLT-001'])
        ->and(DataBarang::query()->cari('001')->count())->toBe(2)
        ->and(DataBarang::query()->cari('  ')->count())->toBe(2);
});

it('memfilter barang yang habis atau tidak melebihi stok minimum dengan scope perlu restok', function (): void {
    DataBarang::factory()->create(['kode_barang' => 'A', 'jumlah_stok' => 0, 'stok_minimum' => 5]);
    DataBarang::factory()->create(['kode_barang' => 'B', 'jumlah_stok' => 5, 'stok_minimum' => 5]);
    DataBarang::factory()->create(['kode_barang' => 'C', 'jumlah_stok' => 6, 'stok_minimum' => 5]);

    expect(DataBarang::query()->perluRestok()->orderBy('kode_barang')->pluck('kode_barang')->all())
        ->toBe(['A', 'B']);
});

it('memiliki relasi ke barang masuk, barang keluar, dan batch stok', function (): void {
    $barang = DataBarang::factory()->create(['kode_barang' => 'PLM-001']);
    $masuk = BarangMasuk::factory()->create(['kode_barang' => 'PLM-001']);
    $keluar = BarangKeluar::factory()->create(['kode_barang' => 'PLM-001']);
    $batch = BatchStok::factory()->create(['kode_barang' => 'PLM-001']);

    expect($barang->barangMasuk()->pluck('no_transaksi_masuk')->all())->toBe([$masuk->no_transaksi_masuk])
        ->and($barang->barangKeluar()->pluck('no_transaksi_keluar')->all())->toBe([$keluar->no_transaksi_keluar])
        ->and($barang->batchStok()->pluck('id')->all())->toBe([$batch->id]);
});

it('menolak jumlah stok negatif lewat CHECK constraint', function (): void {
    DB::table('data_barang')->insert([
        'kode_barang' => 'NEG-001',
        'nama_barang' => 'Barang Negatif',
        'kategori' => 'Test',
        'satuan' => 'pcs',
        'jumlah_stok' => -1,
        'stok_minimum' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
})->throws(QueryException::class);
