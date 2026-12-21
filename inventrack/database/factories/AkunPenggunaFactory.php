<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Peran;
use App\Models\AkunPengguna;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AkunPengguna> */
class AkunPenggunaFactory extends Factory
{
    protected $model = AkunPengguna::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'nama_lengkap' => fake()->name(),
            'password_hash' => 'password',
            'peran' => Peran::AdminGudang,
            'gagal_login' => 0,
            'terkunci_sampai' => null,
        ];
    }

    public function peran(Peran $peran): static
    {
        return $this->state(['peran' => $peran]);
    }
}
