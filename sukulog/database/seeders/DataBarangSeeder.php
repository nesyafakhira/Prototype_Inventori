<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\DataBarang;
use Illuminate\Database\Seeder;

class DataBarangSeeder extends Seeder
{
    public function run(): void
    {
        $daftarBarang = [
            ['kode_barang' => 'PLM-001', 'nama_barang' => 'Oli Mesin 10W-40 1 Liter', 'kategori' => 'Pelumas', 'satuan' => 'botol', 'jumlah_stok' => 48, 'stok_minimum' => 20],
            ['kode_barang' => 'PLM-002', 'nama_barang' => 'Oli Gardan 120 ml', 'kategori' => 'Pelumas', 'satuan' => 'botol', 'jumlah_stok' => 15, 'stok_minimum' => 15],
            ['kode_barang' => 'FLT-001', 'nama_barang' => 'Filter Udara', 'kategori' => 'Filter', 'satuan' => 'pcs', 'jumlah_stok' => 25, 'stok_minimum' => 10],
            ['kode_barang' => 'FLT-002', 'nama_barang' => 'Filter Oli', 'kategori' => 'Filter', 'satuan' => 'pcs', 'jumlah_stok' => 6, 'stok_minimum' => 10],
            ['kode_barang' => 'REM-001', 'nama_barang' => 'Kampas Rem Depan', 'kategori' => 'Rem', 'satuan' => 'set', 'jumlah_stok' => 30, 'stok_minimum' => 12],
            ['kode_barang' => 'REM-002', 'nama_barang' => 'Minyak Rem DOT 4', 'kategori' => 'Rem', 'satuan' => 'botol', 'jumlah_stok' => 0, 'stok_minimum' => 8],
            ['kode_barang' => 'KLS-001', 'nama_barang' => 'Busi Iridium', 'kategori' => 'Kelistrikan', 'satuan' => 'pcs', 'jumlah_stok' => 60, 'stok_minimum' => 20],
            ['kode_barang' => 'KLS-002', 'nama_barang' => 'Aki Kering 12V 5Ah', 'kategori' => 'Kelistrikan', 'satuan' => 'unit', 'jumlah_stok' => 9, 'stok_minimum' => 5],
            ['kode_barang' => 'TRM-001', 'nama_barang' => 'Rantai Roda', 'kategori' => 'Transmisi', 'satuan' => 'set', 'jumlah_stok' => 12, 'stok_minimum' => 5],
            ['kode_barang' => 'TRM-002', 'nama_barang' => 'Gear Set Depan-Belakang', 'kategori' => 'Transmisi', 'satuan' => 'set', 'jumlah_stok' => 4, 'stok_minimum' => 5],
            ['kode_barang' => 'SPN-001', 'nama_barang' => 'Shockbreaker Belakang', 'kategori' => 'Suspensi', 'satuan' => 'pcs', 'jumlah_stok' => 7, 'stok_minimum' => 4],
        ];

        foreach ($daftarBarang as $barang) {
            DataBarang::query()->updateOrCreate(
                ['kode_barang' => $barang['kode_barang']],
                $barang,
            );
        }
    }
}
