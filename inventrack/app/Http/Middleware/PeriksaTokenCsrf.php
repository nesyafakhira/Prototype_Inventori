<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

/**
 * Laravel 13 meloloskan permintaan same-origin tanpa memeriksa token.
 * Di sini token CSRF selalu diperiksa untuk setiap formulir (NFR-02).
 */
class PeriksaTokenCsrf extends PreventRequestForgery
{
    protected function hasValidOrigin($request): bool
    {
        return false;
    }
}
