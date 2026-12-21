<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AkunPengguna;
use App\Services\Dto\HasilLogin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class LoginService
{
    public const BATAS_LOGIN_GAGAL = 5;

    public const MENIT_KUNCI_LOGIN = 15;

    public function proses(string $username, string $password): HasilLogin
    {
        if ($username === '' || $password === '') {
            return HasilLogin::gagal();
        }

        return DB::transaction(function () use ($username, $password): HasilLogin {
            $akun = AkunPengguna::query()
                ->where('username', $username)
                ->lockForUpdate()
                ->first();

            if ($akun === null) {
                return HasilLogin::gagal();
            }

            $sekarang = now();

            if ($akun->terkunci_sampai !== null && $akun->terkunci_sampai->greaterThan($sekarang)) {
                $sisaDetik = $akun->terkunci_sampai->getTimestamp() - $sekarang->getTimestamp();

                return HasilLogin::terkunci(max(1, (int) ceil($sisaDetik / 60)));
            }

            if (! Hash::check($password, $akun->password)) {
                return $this->catatLoginGagal($akun);
            }

            $akun->gagal_login = 0;
            $akun->terkunci_sampai = null;
            $akun->save();

            return HasilLogin::berhasil($akun);
        });
    }

    private function catatLoginGagal(AkunPengguna $akun): HasilLogin
    {
        $percobaan = $akun->gagal_login + 1;

        if ($percobaan >= self::BATAS_LOGIN_GAGAL) {
            $akun->gagal_login = 0;
            $akun->terkunci_sampai = now()->addMinutes(self::MENIT_KUNCI_LOGIN);
            $akun->save();

            return HasilLogin::terkunci(self::MENIT_KUNCI_LOGIN);
        }

        $akun->gagal_login = $percobaan;
        $akun->terkunci_sampai = null;
        $akun->save();

        return HasilLogin::gagal();
    }
}
