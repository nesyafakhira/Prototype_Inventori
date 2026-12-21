<?php

declare(strict_types=1);

use App\Http\Middleware\EnsurePeran;
use App\Http\Middleware\PeriksaTokenCsrf;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['peran' => EnsurePeran::class]);
        $middleware->web(replace: [PreventRequestForgery::class => PeriksaTokenCsrf::class]);

        $middleware->redirectGuestsTo(static function (Request $permintaan): string {
            $permintaan->session()->flash('info', 'Silakan login terlebih dahulu.');

            return route('login');
        });
        $middleware->redirectUsersTo(static fn (Request $permintaan): string => route($permintaan->user()->peran->berandaRoute()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Exc 2a UC-03: MySQL/MariaDB mati, alamat salah, atau basis data belum dibuat.
        $exceptions->render(static function (QueryException $galat) {
            $kodeKoneksi = [1044, 1045, 1049, 2002, 2003, 2005, 2006, 2013];

            if (in_array((int) ($galat->errorInfo[1] ?? 0), $kodeKoneksi, true)) {
                return response()->view('errors.koneksi', [
                    'pesan' => 'Koneksi ke basis data gagal. Pastikan MySQL/MariaDB sudah berjalan dan isi berkas .env sudah benar.',
                ], 500);
            }
        });

        // Token CSRF tidak cocok atau sesi sudah habis.
        $exceptions->render(static function (HttpExceptionInterface $galat, Request $permintaan) {
            if ($galat->getStatusCode() === 419) {
                $saran = $permintaan->routeIs('login.kirim') ? 'coba login lagi' : 'isi ulang formulir';

                return redirect()->back(fallback: route('login'))
                    ->with('danger', "Sesi formulir sudah tidak berlaku. Silakan {$saran}.");
            }
        });
    })
    ->create();
