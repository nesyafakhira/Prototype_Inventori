<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\BatchStok;
use App\Models\DataBarang;
use Illuminate\Database\Seeder;

class BatchStokSeeder extends Seeder
{
    public function run(): void
    {
        $tanggalSaldoAwal = now()->toDateString();

        DataBarang::query()
            ->where('jumlah_stok', '>', 0)
            ->each(function (DataBarang $barang) use ($tanggalSaldoAwal): void {
                BatchStok::query()->updateOrCreate(
                    [
                        'kode_barang' => $barang->kode_barang,
                        'no_transaksi_masuk' => null,
                    ],
                    [
                        'tanggal_masuk' => $tanggalSaldoAwal,
                        'jumlah_awal' => $barang->jumlah_stok,
                        'jumlah_sisa' => $barang->jumlah_stok,
                    ],
                );
            });
    }
}
