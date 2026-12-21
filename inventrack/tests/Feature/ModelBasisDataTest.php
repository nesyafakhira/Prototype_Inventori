<?php

declare(strict_types=1);

use App\Models\BarangMasuk;
use App\Models\BatchStok;
use App\Models\DataBarang;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

/* Struktur tabel mengikuti Model Basis Data; tabel batch ditambahkan untuk FIFO dan kedaluwarsa. */
it('memiliki kolom sesuai Model Basis Data', function (string $tabel, array $kolom): void {
    expect(array_column(Schema::getColumns($tabel), 'type_name', 'name'))->toBe($kolom);
})->with([
    'D1' => ['data_barang', [
        'kode_barang' => 'varchar', 'nama_barang' => 'varchar', 'kategori' => 'varchar', 'satuan' => 'varchar',
        'jumlah_stok' => 'int', 'stok_minimum' => 'int', 'punya_kedaluwarsa' => 'tinyint',
    ]],
    'D2' => ['barang_masuk', [
        'no_transaksi_masuk' => 'int', 'tanggal' => 'date', 'kode_barang' => 'varchar', 'jumlah' => 'int',
        'nama_pemasok' => 'varchar', 'no_surat_jalan' => 'varchar',
    ]],
    'D3' => ['barang_keluar', [
        'no_transaksi_keluar' => 'int', 'tanggal' => 'date', 'kode_barang' => 'varchar', 'jumlah' => 'int', 'nama_peminta' => 'varchar',
    ]],
    'D4' => ['batch_stok', [
        'id_batch' => 'int', 'kode_barang' => 'varchar', 'no_transaksi_masuk' => 'int', 'tanggal_masuk' => 'date',
        'tanggal_kedaluwarsa' => 'date', 'jumlah_awal' => 'int', 'jumlah_sisa' => 'int',
    ]],
    'D5' => ['pemakaian_batch', ['id_pemakaian' => 'int', 'no_transaksi_keluar' => 'int', 'id_batch' => 'int', 'jumlah' => 'int']],
    'pengguna' => ['pengguna', [
        'id_pengguna' => 'int', 'username' => 'varchar', 'nama_lengkap' => 'varchar', 'password_hash' => 'varchar',
        'peran' => 'enum', 'gagal_login' => 'tinyint', 'terkunci_sampai' => 'datetime',
    ]],
]);

it('menolak data yang melanggar constraint', function (Closure $aksi, string $constraint): void {
    $this->seed();

    expect($aksi)->toThrow(QueryException::class, $constraint);
})->with([
    'jumlah masuk nol' => [fn () => BarangMasuk::factory()->create(['kode_barang' => 'FLT-001', 'jumlah' => 0]), 'chk_barang_masuk_jumlah'],
    'sisa batch melebihi isi awal' => [fn () => BatchStok::factory()->create(['kode_barang' => 'FLT-001', 'jumlah_sisa' => 11]), 'chk_batch_stok_jumlah_sisa'],
    'kedaluwarsa sebelum tanggal masuk' => [fn () => BatchStok::factory()->create(['kode_barang' => 'FLT-001', 'tanggal_kedaluwarsa' => '2020-01-01']), 'chk_batch_stok_kedaluwarsa'],
    'barang belum terdaftar' => [fn () => BarangMasuk::factory()->create(['kode_barang' => 'XXX-999']), 'fk_barang_masuk_data_barang'],
    'menghapus barang yang memiliki riwayat' => [fn () => DataBarang::query()->whereKey('FLT-001')->delete(), 'fk_batch_stok_data_barang'],
    'username ganda' => [fn () => DB::table('pengguna')->insert(['username' => 'admin', 'nama_lengkap' => 'x', 'password_hash' => 'x', 'peran' => 'admin_gudang']), 'uq_pengguna_username'],
]);
