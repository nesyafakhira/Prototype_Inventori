<?php

declare(strict_types=1);

use App\Boundaries\FormKeluar;
use App\Enums\Peran;
use App\Http\Controllers\KeluarController;
use App\Models\PemakaianBatch;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;

/* Tanpa transaksi pembungkus dari RefreshDatabase agar pelepasan kunci dapat diperiksa. */
uses(DatabaseMigrations::class);

it('WB-40 rollback melepas kunci baris stok sehingga koneksi lain dapat memakainya', function (): void {
    $this->seed();
    Exceptions::fake();
    masukSebagai(Peran::BagianPenjualan);
    $this->mock(FormKeluar::class)->shouldReceive('tampilkanPesanGagal')->once();
    $this->partialMock(PemakaianBatch::class)->shouldReceive('simpanPemakaian')->andThrow(new RuntimeException('simulasi'));

    app(KeluarController::class)->prosesPermintaan(isianKeluar());

    config(['database.connections.kedua' => config('database.connections.mysql')]);
    $kedua = DB::connection('kedua');
    $kedua->statement('SET innodb_lock_wait_timeout = 1');
    $baris = $kedua->transaction(fn () => $kedua->select("SELECT jumlah_stok FROM data_barang WHERE kode_barang = 'KLS-001' FOR UPDATE"));

    expect(DB::transactionLevel())->toBe(0)->and($baris[0]->jumlah_stok)->toBe(60)->and(jumlahD3())->toBe(0);
});
