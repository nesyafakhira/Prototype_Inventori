<?php

declare(strict_types=1);

namespace App\Boundaries;

use App\Enums\Peran;
use App\Http\Controllers\AuthController;
use Illuminate\Http\Request;

/** «boundary» UC-05 Login. */
class HalamanLogin extends Boundary
{
    protected function argumen(string $operasi, Request $permintaan): array
    {
        return match ($operasi) {
            'login' => [
                $this->teks($permintaan, 'username'),
                // Password tidak dipangkas: spasi dapat menjadi bagian dari password.
                is_string($permintaan->input('password')) ? $permintaan->input('password') : '',
            ],
            default => [],
        };
    }

    public function bukaHalamanLogin(): void
    {
        $this->tampilkan(view('auth.login'));
    }

    public function login(string $username, string $password): void
    {
        app(AuthController::class)->autentikasi($username, $password);
    }

    public function tampilkanAkunTerkunci(int $sisaMenit): void
    {
        $this->tampilkanPesanGagal(sprintf(
            'Terlalu banyak percobaan login gagal. Coba lagi dalam %d menit.',
            $sisaMenit,
        ));
    }

    public function tampilkanMenu(Peran $peran): void
    {
        $this->tampilkan(
            redirect()->route($peran->berandaRoute())->with(
                'success',
                sprintf('Selamat datang, %s (%s).', auth()->user()->nama_lengkap, $peran->label()),
            ),
        );
    }

    public function tampilkanPesanGagal(string $pesan): void
    {
        $this->tampilkan(
            redirect()->route('login')->withErrors(['login' => $pesan])->withInput(['username' => $this->teks(request(), 'username')]),
        );
    }

    public function logout(): void
    {
        app(AuthController::class)->akhiriSesi();

        $this->tampilkan(redirect()->route('login')->with('success', 'Anda telah logout.'));
    }
}
