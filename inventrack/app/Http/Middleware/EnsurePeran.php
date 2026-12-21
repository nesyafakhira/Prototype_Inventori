<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\Peran;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Setiap halaman hanya dapat dibuka oleh peran yang berhak (BR-10). */
class EnsurePeran
{
    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next, string $peranDiizinkan): Response
    {
        /** @var Peran $peran */
        $peran = $request->user()->peran;

        if ($peran !== Peran::from($peranDiizinkan)) {
            return redirect()->route($peran->berandaRoute())->with(
                'danger',
                sprintf('Akses ditolak: peran %s tidak berhak membuka halaman tersebut.', $peran->label()),
            );
        }

        return $next($request);
    }
}
