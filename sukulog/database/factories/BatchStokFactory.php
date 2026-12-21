<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BatchStok;
use App\Models\DataBarang;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BatchStok>
 */
class BatchStokFactory extends Factory
{
    protected $model = BatchStok::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $jumlah = fake()->numberBetween(1, 50);

        return [
            'kode_barang' => DataBarang::factory(),
            'no_transaksi_masuk' => null,
            'tanggal_masuk' => fake()->dateTimeBetween('-1 month', 'now')->format('Y-m-d'),
            'jumlah_awal' => $jumlah,
            'jumlah_sisa' => $jumlah,
        ];
    }

    public function habis(): static
    {
        return $this->state(fn (array $attributes): array => [
            'jumlah_sisa' => 0,
        ]);
    }
}
