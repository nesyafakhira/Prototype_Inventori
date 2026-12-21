<?php

declare(strict_types=1);

namespace App\Enums;

enum Peran: string
{
    case AdminGudang = 'admin_gudang';
    case BagianPenjualan = 'bagian_penjualan';
    case KepalaGudang = 'kepala_gudang';

    public function label(): string
    {
        return match ($this) {
            self::AdminGudang => 'Admin Gudang',
            self::BagianPenjualan => 'Bagian Penjualan',
            self::KepalaGudang => 'Kepala Gudang',
        };
    }

    public function berandaRoute(): string
    {
        return match ($this) {
            self::AdminGudang => 'stok.index',
            self::BagianPenjualan => 'barang-keluar.index',
            self::KepalaGudang => 'laporan.index',
        };
    }

    /**
     * @return array<string, string>
     */
    public function menu(): array
    {
        return match ($this) {
            self::AdminGudang => [
                'stok.index' => 'Daftar Barang',
                'stok.minimum' => 'Stok Minimum',
                'barang-masuk.index' => 'Barang Masuk',
            ],
            self::BagianPenjualan => [
                'barang-keluar.index' => 'Permintaan Barang Keluar',
            ],
            self::KepalaGudang => [
                'laporan.index' => 'Laporan Stok & Mutasi',
            ],
        };
    }
}
