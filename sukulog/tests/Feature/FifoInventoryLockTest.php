<?php

declare(strict_types=1);

use App\Models\BarangKeluar;
use App\Models\BatchStok;
use App\Models\DataBarang;
use App\Models\PemakaianBatch;
use App\Services\Dto\ProsesBarangKeluarData;
use App\Services\FifoInventoryService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;

uses(DatabaseMigrations::class);

it('melepas kunci baris setelah transaksi barang keluar gagal', function (): void {
    DataBarang::factory()->create([
        'kode_barang' => 'PLM-001',
        'nama_barang' => 'Oli Mesin 10W-40',
        'kategori' => 'Pelumas',
        'satuan' => 'botol',
        'jumlah_stok' => 10,
        'stok_minimum' => 5,
    ]);
    BatchStok::factory()->create([
        'kode_barang' => 'PLM-001',
        'no_transaksi_masuk' => null,
        'tanggal_masuk' => '2026-12-01',
        'jumlah_awal' => 10,
        'jumlah_sisa' => 10,
    ]);
    $service = new FifoInventoryService;

    try {
        $service->prosesBarangKeluar(new ProsesBarangKeluarData(
            tanggal: '2026-12-10',
            kodeBarang: 'PLM-001',
            jumlah: 2,
            namaPeminta: str_repeat('A', 150),
        ));
        $this->fail('Seharusnya melempar QueryException karena data terlalu panjang.');
    } catch (QueryException) {
        expect(true)->toBeTrue();
    }

    expect(BarangKeluar::query()->count())->toBe(0)
        ->and(PemakaianBatch::query()->count())->toBe(0)
        ->and(BatchStok::query()->sole()->jumlah_sisa)->toBe(10)
        ->and(DataBarang::query()->findOrFail('PLM-001')->jumlah_stok)->toBe(10)
        ->and(DB::transactionLevel())->toBe(0);

    $koneksiMysql = config('database.connections.mysql');
    $koneksiKedua = new PDO(
        sprintf(
            'mysql:host=%s;port=%s;dbname=%s',
            $koneksiMysql['host'],
            $koneksiMysql['port'],
            $koneksiMysql['database'],
        ),
        $koneksiMysql['username'],
        $koneksiMysql['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
    );
    $koneksiKedua->exec('SET innodb_lock_wait_timeout = 1');
    $koneksiKedua->beginTransaction();

    try {
        $koneksiKedua->query("SELECT jumlah_stok FROM data_barang WHERE kode_barang = 'PLM-001' FOR UPDATE")->fetchAll();
        $lepas = true;
    } catch (PDOException) {
        $lepas = false;
    }

    $koneksiKedua->rollBack();
    $koneksiKedua = null;

    expect($lepas)->toBeTrue();
});
