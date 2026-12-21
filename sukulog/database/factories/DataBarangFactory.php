<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\DataBarang;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DataBarang>
 */
class DataBarangFactory extends Factory
{
    protected $model = DataBarang::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $jumlahStok = fake()->numberBetween(0, 100);
        $stokMinimum = fake()->numberBetween(1, 30);

        return [
            'kode_barang' => strtoupper(fake()->unique()->bothify('BRG-###')),
            'nama_barang' => fake()->words(3, true),
            'kategori' => fake()->word(),
            'satuan' => fake()->randomElement(['pcs', 'botol', 'set', 'unit']),
            'jumlah_stok' => $jumlahStok,
            'stok_minimum' => $stokMinimum,
        ];
    }

    public function habis(): static
    {
        return $this->state(fn (array $attributes): array => [
            'jumlah_stok' => 0,
        ]);
    }

    public function perluRestok(): static
    {
        return $this->state(fn (array $attributes): array => [
            'jumlah_stok' => 5,
            'stok_minimum' => 10,
        ]);
    }
}
