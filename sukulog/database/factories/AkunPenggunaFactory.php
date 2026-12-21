<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Peran;
use App\Models\AkunPengguna;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<AkunPengguna>
 */
class AkunPenggunaFactory extends Factory
{
    protected $model = AkunPengguna::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'nama_lengkap' => fake()->name(),
            'password' => Hash::make('password'),
            'peran' => fake()->randomElement(Peran::cases()),
            'gagal_login' => 0,
            'terkunci_sampai' => null,
        ];
    }

    public function adminGudang(): static
    {
        return $this->state(fn (array $attributes): array => [
            'peran' => Peran::AdminGudang,
        ]);
    }

    public function bagianPenjualan(): static
    {
        return $this->state(fn (array $attributes): array => [
            'peran' => Peran::BagianPenjualan,
        ]);
    }

    public function kepalaGudang(): static
    {
        return $this->state(fn (array $attributes): array => [
            'peran' => Peran::KepalaGudang,
        ]);
    }

    public function terkunci(): static
    {
        return $this->state(fn (array $attributes): array => [
            'gagal_login' => 5,
            'terkunci_sampai' => now()->addMinutes(15),
        ]);
    }
}
