<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Boundaries\HalamanLogin;
use App\Enums\Peran;
use App\Models\AkunPengguna;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

/** «control» UC-05 Login. */
class AuthController
{
    public const BATAS_GAGAL = 5;

    public const DURASI_KUNCI_MENIT = 15;

    /** Satu pesan untuk semua kegagalan agar tidak membocorkan bagian yang salah. */
    private const PESAN_GAGAL = 'Login gagal. Username atau password tidak valid.';

    public function __construct(
        private readonly AkunPengguna $m_AkunPengguna,
        private readonly HalamanLogin $halamanLogin,
    ) {}

    public function autentikasi(string $username, string $password): void
    {
        if (! $this->validasiKredensial($username, $password)) {
            $this->halamanLogin->tampilkanPesanGagal(self::PESAN_GAGAL);

            return;
        }

        $akun = $this->m_AkunPengguna->cariAkun($username);

        if ($akun === null) {
            $this->halamanLogin->tampilkanPesanGagal(self::PESAN_GAGAL);

            return;
        }

        $sisaMenit = $this->cekStatusKunci($akun);

        if ($sisaMenit > 0) {
            $this->halamanLogin->tampilkanAkunTerkunci($sisaMenit);

            return;
        }

        if (! $this->verifikasiPassword($password, $akun->password_hash)) {
            if ($this->m_AkunPengguna->tambahPercobaanGagal($akun->id_pengguna) >= self::BATAS_GAGAL) {
                $this->m_AkunPengguna->kunciAkun($akun->id_pengguna, self::DURASI_KUNCI_MENIT);
                $this->halamanLogin->tampilkanAkunTerkunci(self::DURASI_KUNCI_MENIT);

                return;
            }

            $this->halamanLogin->tampilkanPesanGagal(self::PESAN_GAGAL);

            return;
        }

        $this->m_AkunPengguna->resetPercobaanGagal($akun->id_pengguna);
        $this->buatSesi($akun->id_pengguna, $akun->peran);
        $this->halamanLogin->tampilkanMenu($akun->peran);
    }

    /** Logout: data sesi dikosongkan dan ID sesi diganti. */
    public function akhiriSesi(): void
    {
        Auth::logout();
        Session::invalidate();
        Session::regenerateToken();
    }

    private function validasiKredensial(string $username, string $password): bool
    {
        return $username !== '' && $password !== '';
    }

    /** Sisa masa kunci dalam menit (dibulatkan ke atas); 0 bila akun tidak terkunci. */
    private function cekStatusKunci(AkunPengguna $akun): int
    {
        if ($akun->terkunci_sampai === null) {
            return 0;
        }

        return max(0, (int) ceil(now()->diffInSeconds($akun->terkunci_sampai) / 60));
    }

    private function verifikasiPassword(string $password, string $passwordHash): bool
    {
        return Hash::check($password, $passwordHash);
    }

    private function buatSesi(int $idPengguna, Peran $peran): void
    {
        Auth::loginUsingId($idPengguna);
        Session::regenerate();
        Session::put('peran', $peran->value);
    }
}
