<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\Peran;
use App\Models\AkunPengguna;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsurePeran
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$daftarPeran): Response
    {
        $pengguna = $request->user();

        if (! $pengguna instanceof AkunPengguna) {
            return redirect()->route('login');
        }

        $peranPengguna = $pengguna->peran;

        if (! $peranPengguna instanceof Peran) {
            return redirect()->route('login');
        }

        $peranDiizinkan = array_values(array_filter(
            array_map(static fn (string $nilai): ?Peran => Peran::tryFrom($nilai), $daftarPeran),
        ));

        if (! in_array($peranPengguna, $peranDiizinkan, true)) {
            return redirect()
                ->route($peranPengguna->berandaRoute())
                ->with(
                    'danger',
                    sprintf(
                        'Akses ditolak: peran %s tidak berhak membuka halaman tersebut.',
                        $peranPengguna->label(),
                    ),
                );
        }

        return $next($request);
    }
}
