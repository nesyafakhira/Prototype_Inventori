<?php

declare(strict_types=1);

namespace App\Services\Dto;

use App\Enums\StatusLogin;
use App\Models\AkunPengguna;

final readonly class HasilLogin
{
    private function __construct(
        public StatusLogin $status,
        public ?AkunPengguna $akun = null,
        public int $sisaMenit = 0,
    ) {}

    public static function berhasil(AkunPengguna $akun): self
    {
        return new self(StatusLogin::Berhasil, $akun, 0);
    }

    public static function gagal(): self
    {
        return new self(StatusLogin::Gagal, null, 0);
    }

    public static function terkunci(int $sisaMenit): self
    {
        return new self(StatusLogin::Terkunci, null, $sisaMenit);
    }
}
