<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BarangKeluar;
use App\Models\BatchStok;
use App\Models\PemakaianBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PemakaianBatch>
 */
class PemakaianBatchFactory extends Factory
{
    protected $model = PemakaianBatch::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'no_transaksi_keluar' => BarangKeluar::factory(),
            'batch_stok_id' => BatchStok::factory(),
            'jumlah' => fake()->numberBetween(1, 10),
        ];
    }
}
