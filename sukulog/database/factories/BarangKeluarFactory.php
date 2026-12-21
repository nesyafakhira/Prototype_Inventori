<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BarangKeluar;
use App\Models\DataBarang;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BarangKeluar>
 */
class BarangKeluarFactory extends Factory
{
    protected $model = BarangKeluar::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tanggal' => fake()->dateTimeBetween('-1 month', 'now')->format('Y-m-d'),
            'kode_barang' => DataBarang::factory(),
            'jumlah' => fake()->numberBetween(1, 20),
            'nama_peminta' => fake()->name(),
        ];
    }
}
