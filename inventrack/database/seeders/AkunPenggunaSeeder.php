<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Peran;
use App\Models\AkunPengguna;
use Illuminate\Database\Seeder;

/** Akun contoh, satu untuk setiap peran. Password disimpan sebagai hash bcrypt. */
class AkunPenggunaSeeder extends Seeder
{
    public function run(): void
    {
        $daftarAkun = [
            ['admin', 'Andi Pratama', 'admin123', Peran::AdminGudang],
            ['penjualan', 'Budi Santoso', 'penjualan123', Peran::BagianPenjualan],
            ['kepala', 'Citra Lestari', 'kepala123', Peran::KepalaGudang],
        ];

        foreach ($daftarAkun as [$username, $namaLengkap, $password, $peran]) {
            AkunPengguna::query()->create([
                'username' => $username,
                'nama_lengkap' => $namaLengkap,
                'password_hash' => $password,
                'peran' => $peran,
            ]);
        }
    }
}
