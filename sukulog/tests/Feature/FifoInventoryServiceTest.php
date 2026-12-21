<?php

declare(strict_types=1);

use App\Enums\StatusStok;
use App\Exceptions\StokTidakCukupException;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\BatchStok;
use App\Models\DataBarang;
use App\Models\PemakaianBatch;
use App\Services\Dto\CatatBarangMasukData;
use App\Services\Dto\ProsesBarangKeluarData;
use App\Services\FifoInventoryService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function siapkanBarangFifo(string $kodeBarang, int $jumlahStok, int $stokMinimum): DataBarang
{
    return DataBarang::factory()->create([
        'kode_barang' => $kodeBarang,
        'nama_barang' => 'Oli Mesin 10W-40',
        'kategori' => 'Pelumas',
        'satuan' => 'botol',
        'jumlah_stok' => $jumlahStok,
        'stok_minimum' => $stokMinimum,
    ]);
}

function buatBatchFifo(string $kodeBarang, string $tanggalMasuk, int $jumlah): BatchStok
{
    return BatchStok::factory()->create([
        'kode_barang' => $kodeBarang,
        'no_transaksi_masuk' => null,
        'tanggal_masuk' => $tanggalMasuk,
        'jumlah_awal' => $jumlah,
        'jumlah_sisa' => $jumlah,
    ]);
}

function totalSisaBatch(string $kodeBarang): int
{
    return (int) BatchStok::query()
        ->where('kode_barang', $kodeBarang)
        ->sum('jumlah_sisa');
}

it('mencatat barang masuk, membuat batch, dan menambah stok', function (): void {
    $barang = siapkanBarangFifo('PLM-001', 10, 5);
    buatBatchFifo('PLM-001', '2026-12-01', 10);
    $service = new FifoInventoryService;

    $hasil = $service->catatBarangMasuk(new CatatBarangMasukData(
        tanggal: '2026-12-15',
        kodeBarang: 'PLM-001',
        jumlah: 7,
        namaPemasok: 'CV Sumber Jaya',
        noSuratJalan: 'SJ-001',
    ));

    expect($hasil)->toBeInstanceOf(BarangMasuk::class)
        ->and($hasil->no_transaksi_masuk)->toBeInt()
        ->and($hasil->tanggal->toDateString())->toBe('2026-12-15')
        ->and($hasil->kode_barang)->toBe('PLM-001')
        ->and($hasil->jumlah)->toBe(7)
        ->and($hasil->nama_pemasok)->toBe('CV Sumber Jaya')
        ->and($hasil->no_surat_jalan)->toBe('SJ-001');

    $batchBaru = BatchStok::query()
        ->where('no_transaksi_masuk', $hasil->no_transaksi_masuk)
        ->sole();

    expect($batchBaru->kode_barang)->toBe('PLM-001')
        ->and($batchBaru->tanggal_masuk->toDateString())->toBe('2026-12-15')
        ->and($batchBaru->jumlah_awal)->toBe(7)
        ->and($batchBaru->jumlah_sisa)->toBe(7);

    $barangSegar = $barang->fresh();

    expect($barangSegar->jumlah_stok)->toBe(17)
        ->and(totalSisaBatch('PLM-001'))->toBe($barangSegar->jumlah_stok);
});

it('mengonsumsi batch FIFO berurutan tanggal lalu id dengan sebagian dan penuh', function (): void {
    $barang = siapkanBarangFifo('PLM-001', 30, 5);
    $batchA = buatBatchFifo('PLM-001', '2026-12-01', 10);
    $batchB = buatBatchFifo('PLM-001', '2026-12-01', 10);
    $batchC = buatBatchFifo('PLM-001', '2026-12-05', 10);
    $service = new FifoInventoryService;

    $hasil = $service->prosesBarangKeluar(new ProsesBarangKeluarData(
        tanggal: '2026-12-10',
        kodeBarang: 'PLM-001',
        jumlah: 15,
        namaPeminta: 'Budi Santoso',
    ));

    $keluar = BarangKeluar::query()->sole();

    expect($hasil->noTransaksi)->toBe($keluar->no_transaksi_keluar)
        ->and($hasil->sisaStok)->toBe(15)
        ->and($hasil->perluRestok)->toBeFalse()
        ->and($keluar->tanggal->toDateString())->toBe('2026-12-10')
        ->and($keluar->jumlah)->toBe(15)
        ->and($keluar->nama_peminta)->toBe('Budi Santoso')
        ->and($batchA->fresh()->jumlah_sisa)->toBe(0)
        ->and($batchB->fresh()->jumlah_sisa)->toBe(5)
        ->and($batchC->fresh()->jumlah_sisa)->toBe(10);

    $pemakaian = PemakaianBatch::query()
        ->where('no_transaksi_keluar', $hasil->noTransaksi)
        ->orderBy('id')
        ->get()
        ->map(static fn (PemakaianBatch $baris): array => [$baris->batch_stok_id, $baris->jumlah])
        ->all();

    expect($pemakaian)->toBe([
        [$batchA->id, 10],
        [$batchB->id, 5],
    ]);

    $barangSegar = $barang->fresh();

    expect($barangSegar->jumlah_stok)->toBe(15)
        ->and(totalSisaBatch('PLM-001'))->toBe($barangSegar->jumlah_stok);
});

it('mengonsumsi lintas beberapa batch dan memberi tanda perlu restok', function (): void {
    $barang = siapkanBarangFifo('PLM-001', 30, 5);
    $batchA = buatBatchFifo('PLM-001', '2026-12-01', 10);
    $batchB = buatBatchFifo('PLM-001', '2026-12-01', 10);
    $batchC = buatBatchFifo('PLM-001', '2026-12-05', 10);
    $service = new FifoInventoryService;

    $hasil = $service->prosesBarangKeluar(new ProsesBarangKeluarData(
        tanggal: '2026-12-10',
        kodeBarang: 'PLM-001',
        jumlah: 25,
        namaPeminta: 'Budi Santoso',
    ));

    expect($hasil->sisaStok)->toBe(5)
        ->and($hasil->perluRestok)->toBeTrue()
        ->and($batchA->fresh()->jumlah_sisa)->toBe(0)
        ->and($batchB->fresh()->jumlah_sisa)->toBe(0)
        ->and($batchC->fresh()->jumlah_sisa)->toBe(5)
        ->and($barang->fresh()->statusStok())->toBe(StatusStok::PerluRestok);

    $pemakaian = PemakaianBatch::query()
        ->where('no_transaksi_keluar', $hasil->noTransaksi)
        ->orderBy('id')
        ->get()
        ->map(static fn (PemakaianBatch $baris): array => [$baris->batch_stok_id, $baris->jumlah])
        ->all();

    expect($pemakaian)->toBe([
        [$batchA->id, 10],
        [$batchB->id, 10],
        [$batchC->id, 5],
    ]);

    $barangSegar = $barang->fresh();

    expect(totalSisaBatch('PLM-001'))->toBe($barangSegar->jumlah_stok)
        ->and(totalSisaBatch('PLM-001'))->toBe(5);
});

it('menandai perlu restok saat stok habis setelah pengeluaran', function (): void {
    $barang = siapkanBarangFifo('PLM-001', 10, 5);
    $batch = buatBatchFifo('PLM-001', '2026-12-01', 10);
    $service = new FifoInventoryService;

    $hasil = $service->prosesBarangKeluar(new ProsesBarangKeluarData(
        tanggal: '2026-12-10',
        kodeBarang: 'PLM-001',
        jumlah: 10,
        namaPeminta: 'Budi Santoso',
    ));

    expect($hasil->sisaStok)->toBe(0)
        ->and($hasil->perluRestok)->toBeTrue()
        ->and($batch->fresh()->jumlah_sisa)->toBe(0)
        ->and($barang->fresh()->statusStok())->toBe(StatusStok::Habis)
        ->and(totalSisaBatch('PLM-001'))->toBe($barang->fresh()->jumlah_stok);
});

it('melempar StokTidakCukupException dan rollback tanpa perubahan saat stok kurang', function (): void {
    $barang = siapkanBarangFifo('PLM-001', 10, 5);
    $batch = buatBatchFifo('PLM-001', '2026-12-01', 10);
    $service = new FifoInventoryService;
    $levelTransaksiAwal = DB::transactionLevel();

    try {
        $service->prosesBarangKeluar(new ProsesBarangKeluarData(
            tanggal: '2026-12-10',
            kodeBarang: 'PLM-001',
            jumlah: 11,
            namaPeminta: 'Budi Santoso',
        ));
        $this->fail('Seharusnya melempar StokTidakCukupException.');
    } catch (StokTidakCukupException $e) {
        expect($e->stokTersedia)->toBe(10)
            ->and($e->jumlahDiminta)->toBe(11)
            ->and($e->getMessage())->toBe('Stok tidak cukup. Diminta 11, stok tersedia 10.');
    }

    expect(BarangKeluar::query()->count())->toBe(0)
        ->and(PemakaianBatch::query()->count())->toBe(0)
        ->and($batch->fresh()->jumlah_sisa)->toBe(10)
        ->and($barang->fresh()->jumlah_stok)->toBe(10)
        ->and(totalSisaBatch('PLM-001'))->toBe($barang->fresh()->jumlah_stok)
        ->and(DB::transactionLevel())->toBe($levelTransaksiAwal);
});

it('menolak barang keluar yang tidak ditemukan saat diproses tanpa mengubah data', function (): void {
    $service = new FifoInventoryService;
    $levelTransaksiAwal = DB::transactionLevel();

    try {
        $service->prosesBarangKeluar(new ProsesBarangKeluarData(
            tanggal: '2026-12-10',
            kodeBarang: 'XXX-999',
            jumlah: 1,
            namaPeminta: 'Budi Santoso',
        ));
        $this->fail('Seharusnya melempar ModelNotFoundException.');
    } catch (ModelNotFoundException) {
        expect(true)->toBeTrue();
    }

    expect(BarangKeluar::query()->count())->toBe(0)
        ->and(PemakaianBatch::query()->count())->toBe(0)
        ->and(DB::transactionLevel())->toBe($levelTransaksiAwal);
});

it('mengembalikan transaksi saat nama peminta melebihi batas kolom', function (): void {
    $barang = siapkanBarangFifo('PLM-001', 10, 5);
    $batch = buatBatchFifo('PLM-001', '2026-12-01', 10);
    $service = new FifoInventoryService;
    $levelTransaksiAwal = DB::transactionLevel();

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
        ->and($batch->fresh()->jumlah_sisa)->toBe(10)
        ->and($barang->fresh()->jumlah_stok)->toBe(10)
        ->and(DB::transactionLevel())->toBe($levelTransaksiAwal);
});

it('menolak barang masuk dengan kode barang yang tidak terdaftar lewat foreign key tanpa mengubah stok', function (): void {
    siapkanBarangFifo('PLM-001', 10, 5);
    $service = new FifoInventoryService;
    $levelTransaksiAwal = DB::transactionLevel();

    try {
        $service->catatBarangMasuk(new CatatBarangMasukData(
            tanggal: '2026-12-15',
            kodeBarang: 'XXX-999',
            jumlah: 5,
            namaPemasok: 'CV Sumber Jaya',
            noSuratJalan: 'SJ-001',
        ));
        $this->fail('Seharusnya melempar QueryException karena foreign key.');
    } catch (QueryException) {
        expect(true)->toBeTrue();
    }

    expect(BarangMasuk::query()->count())->toBe(0)
        ->and(BatchStok::query()->count())->toBe(0)
        ->and(DataBarang::query()->findOrFail('PLM-001')->jumlah_stok)->toBe(10)
        ->and(DB::transactionLevel())->toBe($levelTransaksiAwal);
});

it('menjaga invariant jumlah sisa batch sama dengan jumlah stok setelah rangkaian transaksi', function (): void {
    $barang = siapkanBarangFifo('PLM-001', 0, 5);
    $service = new FifoInventoryService;

    $masukPertama = $service->catatBarangMasuk(new CatatBarangMasukData(
        tanggal: '2026-12-01',
        kodeBarang: 'PLM-001',
        jumlah: 10,
        namaPemasok: 'CV Sumber Jaya',
        noSuratJalan: 'SJ-001',
    ));

    $service->prosesBarangKeluar(new ProsesBarangKeluarData(
        tanggal: '2026-12-03',
        kodeBarang: 'PLM-001',
        jumlah: 4,
        namaPeminta: 'Budi Santoso',
    ));

    $service->catatBarangMasuk(new CatatBarangMasukData(
        tanggal: '2026-12-05',
        kodeBarang: 'PLM-001',
        jumlah: 5,
        namaPemasok: 'CV Sumber Jaya',
        noSuratJalan: 'SJ-002',
    ));

    expect(totalSisaBatch('PLM-001'))->toBe($barang->fresh()->jumlah_stok);

    $keluarTerakhir = $service->prosesBarangKeluar(new ProsesBarangKeluarData(
        tanggal: '2026-12-06',
        kodeBarang: 'PLM-001',
        jumlah: 8,
        namaPeminta: 'Budi Santoso',
    ));

    $batchMasukPertama = BatchStok::query()
        ->where('no_transaksi_masuk', $masukPertama->no_transaksi_masuk)
        ->sole();

    expect($keluarTerakhir->sisaStok)->toBe(3)
        ->and($keluarTerakhir->perluRestok)->toBeTrue()
        ->and($batchMasukPertama->jumlah_sisa)->toBe(0)
        ->and(totalSisaBatch('PLM-001'))->toBe(3)
        ->and($barang->fresh()->jumlah_stok)->toBe(3)
        ->and(totalSisaBatch('PLM-001'))->toBe($barang->fresh()->jumlah_stok);
});
