<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BatchStok;
use App\Models\DataBarang;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BatchStok> */
class BatchStokFactory extends Factory
{
    protected $model = BatchStok::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'kode_barang' => DataBarang::factory(),
            'no_transaksi_masuk' => null,
            'tanggal_masuk' => today()->toDateString(),
            'tanggal_kedaluwarsa' => null,
            'jumlah_awal' => 10,
            'jumlah_sisa' => 10,
        ];
    }
}
