<?php

declare(strict_types=1);

use App\Enums\Peran;
use App\Enums\StatusStok;
use App\Models\AkunPengguna;
use App\Models\BatchStok;
use App\Models\DataBarang;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('mengisi 11 barang, 3 akun demo, dan batch saldo awal', function (): void {
    $this->seed(DatabaseSeeder::class);

    expect(DataBarang::query()->count())->toBe(11)
        ->and(AkunPengguna::query()->count())->toBe(3)
        ->and(BatchStok::query()->whereNull('no_transaksi_masuk')->count())->toBe(10);
});

it('mengisi akun demo dengan peran dan password yang benar', function (): void {
    $this->seed(DatabaseSeeder::class);

    $admin = AkunPengguna::query()->where('username', 'admin')->firstOrFail();
    $penjualan = AkunPengguna::query()->where('username', 'penjualan')->firstOrFail();
    $kepala = AkunPengguna::query()->where('username', 'kepala')->firstOrFail();

    expect($admin->peran)->toBe(Peran::AdminGudang)
        ->and($admin->nama_lengkap)->toBe('Andi Pratama')
        ->and(Hash::check('admin123', $admin->password))->toBeTrue()
        ->and($penjualan->peran)->toBe(Peran::BagianPenjualan)
        ->and(Hash::check('penjualan123', $penjualan->password))->toBeTrue()
        ->and($kepala->peran)->toBe(Peran::KepalaGudang)
        ->and(Hash::check('kepala123', $kepala->password))->toBeTrue();
});

it('mengisi data barang dan status stok seed dengan benar', function (): void {
    $this->seed(DatabaseSeeder::class);

    $oliGardan = DataBarang::query()->findOrFail('PLM-002');
    $minyakRem = DataBarang::query()->findOrFail('REM-002');

    expect(DataBarang::query()->findOrFail('PLM-001')->jumlah_stok)->toBe(48)
        ->and($oliGardan->statusStok())->toBe(StatusStok::PerluRestok)
        ->and($minyakRem->statusStok())->toBe(StatusStok::Habis)
        ->and(BatchStok::query()->where('kode_barang', 'REM-002')->count())->toBe(0)
        ->and(BatchStok::query()->where('kode_barang', 'PLM-001')->firstOrFail()->jumlah_sisa)->toBe(48);
});
