<?php

declare(strict_types=1);

namespace App\Providers;

use App\Boundaries\FormKeluar;
use App\Boundaries\FormMasuk;
use App\Boundaries\HalamanLaporan;
use App\Boundaries\HalamanLogin;
use App\Boundaries\HalamanStok;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /** Boundary dan control pada satu use case harus memakai objek boundary yang sama. */
    public array $singletons = [
        HalamanLogin::class => HalamanLogin::class,
        HalamanStok::class => HalamanStok::class,
        FormMasuk::class => FormMasuk::class,
        FormKeluar::class => FormKeluar::class,
        HalamanLaporan::class => HalamanLaporan::class,
    ];

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
        Paginator::useBootstrapFive();

        // Pelengkap kunci akun: membatasi percobaan login beruntun per username dan alamat IP.
        RateLimiter::for('login', static fn (Request $permintaan): Limit => Limit::perMinute(10)
            ->by(sha1(mb_strtolower(json_encode($permintaan->input('username'))).'|'.$permintaan->ip()))
            ->response(static fn (Request $permintaan, array $header): RedirectResponse => redirect()
                ->route('login')
                ->withErrors(['login' => sprintf(
                    'Terlalu banyak percobaan login. Coba lagi dalam %d detik.',
                    $header['Retry-After'],
                )])));
    }
}
