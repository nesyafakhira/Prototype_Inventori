<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\BatchStok;
use App\Models\DataBarang;
use Illuminate\Database\Seeder;

/**
 * Data master barang beserta batch saldo awalnya.
 *
 * Kolom batch: [jumlah, umur batch dalam hari, sisa masa simpan dalam hari atau null].
 * Tanggal dihitung dari hari seeder dijalankan agar contoh kedaluwarsa tetap relevan.
 */
class DataBarangSeeder extends Seeder
{
    public function run(): void
    {
        $daftarBarang = [
            // kode, nama, kategori, satuan, stok minimum, punya kedaluwarsa, batch saldo awal
            ['PLM-001', 'Oli Mesin 10W-40 1 Liter', 'Pelumas', 'botol', 20, true, [[8, 90, 20], [40, 30, 365]]],
            ['PLM-002', 'Oli Gardan 120 ml', 'Pelumas', 'botol', 15, true, [[15, 60, 300]]],
            ['FLT-001', 'Filter Udara', 'Filter', 'pcs', 10, false, [[25, 45, null]]],
            ['FLT-002', 'Filter Oli', 'Filter', 'pcs', 10, false, [[6, 45, null]]],
            ['REM-001', 'Kampas Rem Depan', 'Rem', 'set', 12, false, [[30, 40, null]]],
            ['REM-002', 'Minyak Rem DOT 4', 'Rem', 'botol', 8, true, []],
            ['KLS-001', 'Busi Iridium', 'Kelistrikan', 'pcs', 20, false, [[20, 60, null], [40, 15, null]]],
            ['KLS-002', 'Aki Kering 12V 5Ah', 'Kelistrikan', 'unit', 5, false, [[9, 35, null]]],
            ['TRM-001', 'Rantai Roda', 'Transmisi', 'set', 5, false, [[12, 50, null]]],
            ['TRM-002', 'Gear Set Depan-Belakang', 'Transmisi', 'set', 5, false, [[4, 50, null]]],
            ['SPN-001', 'Shockbreaker Belakang', 'Suspensi', 'pcs', 4, false, [[7, 25, null]]],
        ];

        foreach ($daftarBarang as [$kode, $nama, $kategori, $satuan, $stokMinimum, $punyaKedaluwarsa, $daftarBatch]) {
            DataBarang::query()->create([
                'kode_barang' => $kode,
                'nama_barang' => $nama,
                'kategori' => $kategori,
                'satuan' => $satuan,
                'jumlah_stok' => array_sum(array_column($daftarBatch, 0)),
                'stok_minimum' => $stokMinimum,
                'punya_kedaluwarsa' => $punyaKedaluwarsa,
            ]);

            foreach ($daftarBatch as [$jumlah, $umurHari, $sisaHari]) {
                BatchStok::query()->create([
                    'kode_barang' => $kode,
                    'tanggal_masuk' => today()->subDays($umurHari),
                    'tanggal_kedaluwarsa' => $sisaHari === null ? null : today()->addDays($sisaHari),
                    'jumlah_awal' => $jumlah,
                    'jumlah_sisa' => $jumlah,
                ]);
            }
        }
    }
}
