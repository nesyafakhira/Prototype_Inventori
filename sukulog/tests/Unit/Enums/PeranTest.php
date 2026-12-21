<?php

declare(strict_types=1);

use App\Enums\Peran;

it('memetakan semua peran ke nilai string yang benar', function (): void {
    expect(Peran::AdminGudang->value)->toBe('admin_gudang')
        ->and(Peran::BagianPenjualan->value)->toBe('bagian_penjualan')
        ->and(Peran::KepalaGudang->value)->toBe('kepala_gudang')
        ->and(Peran::cases())->toHaveCount(3);
});

it('memberi label yang tepat untuk setiap peran', function (): void {
    expect(Peran::AdminGudang->label())->toBe('Admin Gudang')
        ->and(Peran::BagianPenjualan->label())->toBe('Bagian Penjualan')
        ->and(Peran::KepalaGudang->label())->toBe('Kepala Gudang');
});

it('menentukan route beranda dan menu untuk setiap peran', function (): void {
    expect(Peran::AdminGudang->berandaRoute())->toBe('stok.index')
        ->and(Peran::BagianPenjualan->berandaRoute())->toBe('barang-keluar.index')
        ->and(Peran::KepalaGudang->berandaRoute())->toBe('laporan.index')
        ->and(Peran::AdminGudang->menu())->toHaveKeys(['stok.index', 'stok.minimum', 'barang-masuk.index'])
        ->and(Peran::BagianPenjualan->menu())->toHaveKeys(['barang-keluar.index'])
        ->and(Peran::KepalaGudang->menu())->toHaveKeys(['laporan.index']);
});

it('membuat enum peran dari nilai string', function (): void {
    expect(Peran::from('admin_gudang'))->toBe(Peran::AdminGudang)
        ->and(Peran::tryFrom('peran_tidak_ada'))->toBeNull();
});
