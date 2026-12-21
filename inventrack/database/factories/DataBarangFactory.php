<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BatchStok;
use App\Models\DataBarang;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DataBarang> */
class DataBarangFactory extends Factory
{
    protected $model = DataBarang::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'kode_barang' => strtoupper(fake()->unique()->bothify('BRG-####')),
            'nama_barang' => fake()->words(3, true),
            'kategori' => 'Umum',
            'satuan' => 'pcs',
            'jumlah_stok' => 0,
            'stok_minimum' => 5,
            'punya_kedaluwarsa' => false,
        ];
    }

    /**
     * Membuat batch sekaligus menyamakan jumlah_stok dengan total isi batch.
     *
     * @param  list<array{0: int, 1: string, 2?: string|null}>  $daftarBatch  [jumlah, tanggal masuk, tanggal kedaluwarsa]
     */
    public function denganBatch(array $daftarBatch): static
    {
        return $this
            ->state([
                'jumlah_stok' => array_sum(array_column($daftarBatch, 0)),
                'punya_kedaluwarsa' => isset($daftarBatch[0][2]),
            ])
            ->afterCreating(function (DataBarang $barang) use ($daftarBatch): void {
                foreach ($daftarBatch as $batch) {
                    BatchStok::query()->create([
                        'kode_barang' => $barang->kode_barang,
                        'tanggal_masuk' => $batch[1],
                        'tanggal_kedaluwarsa' => $batch[2] ?? null,
                        'jumlah_awal' => $batch[0],
                        'jumlah_sisa' => $batch[0],
                    ]);
                }
            });
    }
}
