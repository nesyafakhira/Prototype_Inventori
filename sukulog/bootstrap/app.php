<?php

declare(strict_types=1);

use App\Enums\Peran;
use App\Http\Controllers\AuthController;
use App\Http\Middleware\EnsurePeran;
use App\Models\AkunPengguna;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'peran' => EnsurePeran::class,
        ]);

        $middleware->redirectUsersTo(static function (Request $request): string {
            $pengguna = $request->user();

            if ($pengguna instanceof AkunPengguna && $pengguna->peran instanceof Peran) {
                return route($pengguna->peran->berandaRoute());
            }

            return '/';
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();
