<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\RateLimiter;

final class LoginRateLimiter
{
    public const BATAS_PERCOBAAN = 10;

    public const DETIK_DECAY = 60;

    public function kunci(string $username, string $ip): string
    {
        return 'login:' . hash('sha256', mb_strtolower(trim($username)) . '|' . $ip);
    }

    public function terlaluBanyak(string $kunci): bool
    {
        return RateLimiter::tooManyAttempts($kunci, self::BATAS_PERCOBAAN);
    }

    public function sisaDetik(string $kunci): int
    {
        return RateLimiter::availableIn($kunci);
    }

    public function catat(string $kunci): void
    {
        RateLimiter::hit($kunci, self::DETIK_DECAY);
    }

    public function bersihkan(string $kunci): void
    {
        RateLimiter::clear($kunci);
    }
}
