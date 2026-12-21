<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Peran;
use App\Models\AkunPengguna;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AkunPenggunaSeeder extends Seeder
{
    public function run(): void
    {
        $akun = [
            ['username' => 'admin', 'nama_lengkap' => 'Andi Pratama', 'password' => 'admin123', 'peran' => Peran::AdminGudang],
            ['username' => 'penjualan', 'nama_lengkap' => 'Budi Santoso', 'password' => 'penjualan123', 'peran' => Peran::BagianPenjualan],
            ['username' => 'kepala', 'nama_lengkap' => 'Citra Lestari', 'password' => 'kepala123', 'peran' => Peran::KepalaGudang],
        ];

        foreach ($akun as $data) {
            AkunPengguna::query()->updateOrCreate(
                ['username' => $data['username']],
                [
                    'nama_lengkap' => $data['nama_lengkap'],
                    'password' => Hash::make($data['password']),
                    'peran' => $data['peran'],
                    'gagal_login' => 0,
                    'terkunci_sampai' => null,
                ],
            );
        }
    }
}
