<?php

declare(strict_types=1);

use App\Enums\Peran;
use App\Models\AkunPengguna;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\BatchStok;
use App\Models\DataBarang;
use Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature', 'Unit');

/** Login sebagai akun contoh dari seeder. */
function masukSebagai(Peran $peran): TestCase
{
    return test()->actingAs(AkunPengguna::query()->where('peran', $peran)->firstOrFail());
}

/**
 * @param  array<string, mixed>  $ubah
 * @return array<string, mixed>
 */
function isianMasuk(array $ubah = []): array
{
    return $ubah + [
        'tanggal' => today()->toDateString(),
        'kode_barang' => 'FLT-001',
        'jumlah' => '10',
        'tanggal_kedaluwarsa' => '',
        'nama_pemasok' => 'PT Sumber Part',
        'no_surat_jalan' => 'SJ-001',
        'hasil_pemeriksaan' => 'sesuai',
    ];
}

/**
 * @param  array<string, mixed>  $ubah
 * @return array<string, mixed>
 */
function isianKeluar(array $ubah = []): array
{
    return $ubah + [
        'tanggal' => today()->toDateString(),
        'kode_barang' => 'KLS-001',
        'jumlah' => '5',
    ];
}

function stok(string $kode): int
{
    return DataBarang::query()->findOrFail($kode)->jumlah_stok;
}

function jumlahD2(): int
{
    return BarangMasuk::query()->count();
}

/** Nomor transaksi terakhir; penomoran AUTO_INCREMENT tidak selalu mulai dari 1 pada basis data uji. */
function noMasuk(): int
{
    return (int) BarangMasuk::query()->max('no_transaksi_masuk');
}

function noKeluar(): int
{
    return (int) BarangKeluar::query()->max('no_transaksi_keluar');
}

function jumlahD3(): int
{
    return BarangKeluar::query()->count();
}

/**
 * Isi batch suatu barang sesuai urutan nomor batch.
 *
 * @return list<int>
 */
function sisaBatch(string $kode): array
{
    return BatchStok::query()->where('kode_barang', $kode)->orderBy('id_batch')->pluck('jumlah_sisa')->all();
}

/** Tanggal relatif terhadap hari ini, misalnya hari(-1) untuk kemarin. */
function hari(int $selisih): string
{
    return today()->addDays($selisih)->toDateString();
}

/** Menjalankan operasi private suatu objek untuk pengujian jalur. */
function panggil(object $objek, string $operasi, mixed ...$parameter): mixed
{
    return (new ReflectionMethod($objek, $operasi))->invoke($objek, ...$parameter);
}
