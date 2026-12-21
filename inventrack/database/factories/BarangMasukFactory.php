<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BarangMasuk;
use App\Models\DataBarang;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BarangMasuk> */
class BarangMasukFactory extends Factory
{
    protected $model = BarangMasuk::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'tanggal' => today()->toDateString(),
            'kode_barang' => DataBarang::factory(),
            'jumlah' => fake()->numberBetween(1, 50),
            'nama_pemasok' => fake()->company(),
            'no_surat_jalan' => strtoupper(fake()->bothify('SJ-####')),
        ];
    }
}
