<?php

declare(strict_types=1);

use App\Enums\Peran;
use App\Models\AkunPengguna;
use App\Models\DataBarang;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('T-12 menolak stok negatif langsung di basis data', function (): void {
    $this->seed();

    expect(fn () => DataBarang::query()->whereKey('KLS-001')->update(['jumlah_stok' => -1]))
        ->toThrow(QueryException::class, 'chk_data_barang_jumlah_stok');
});

it('T-13 menampilkan pesan koneksi gagal tanpa data saat basis data mati', function (bool $modeDebug): void {
    $admin = new AkunPengguna(['nama_lengkap' => 'Andi Pratama', 'peran' => Peran::AdminGudang]);
    config(['app.debug' => $modeDebug, 'database.connections.mysql.port' => 1]);
    DB::purge('mysql');

    try {
        $this->actingAs($admin)->get(route('stok.index'))
            ->assertStatus(500)
            ->assertSee('Sistem tidak dapat terhubung ke database')
            ->assertDontSee('SQLSTATE')
            ->assertDontSee('PLM-001');
        $this->actingAs($admin)->get(route('barang-masuk.index'))
            ->assertStatus(500)
            ->assertSee('Koneksi ke basis data gagal.')
            ->assertDontSee('SQLSTATE');
    } finally {
        config(['database.connections.mysql.port' => env('DB_PORT', 3306)]);
        DB::purge('mysql');
    }
})->with(['mode biasa' => false, 'mode debug' => true]);

it('T-27 menolak token CSRF yang dimanipulasi', function (Peran $peran, string $route, array $isian, array $header): void {
    $this->seed();
    masukSebagai($peran);
    $this->app['env'] = 'local';

    $this->withSession(['_token' => 'token-asli'])->followingRedirects()
        ->from(route($route.'.index'))
        ->post(route($route === 'barang-masuk' ? 'barang-masuk.simpan' : 'barang-keluar.ajukan'), $isian + ['_token' => 'token-palsu'], $header)
        ->assertOk()
        ->assertSee('Sesi formulir sudah tidak berlaku. Silakan isi ulang formulir.');

    expect(jumlahD2())->toBe(0)->and(jumlahD3())->toBe(0);
})->with([
    'barang masuk' => [Peran::AdminGudang, 'barang-masuk', fn () => isianMasuk()],
    'barang keluar' => [Peran::BagianPenjualan, 'barang-keluar', fn () => isianKeluar()],
])->with([
    'tanpa header asal' => [[]],
    'dari peramban yang sama' => [['Sec-Fetch-Site' => 'same-origin']],
]);

it('T-27 menerima token CSRF yang benar', function (): void {
    $this->seed();
    masukSebagai(Peran::AdminGudang);
    $this->app['env'] = 'local';

    $this->withSession(['_token' => 'token-asli'])->post(route('barang-masuk.simpan'), isianMasuk() + ['_token' => 'token-asli']);

    expect(jumlahD2())->toBe(1);
});

it('T-38 tidak melayani berkas sensitif', function (string $berkas): void {
    $this->get('/'.$berkas)->assertNotFound()->assertSee('Halaman tidak ditemukan');
})->with(['.env', 'composer.json', 'README.md', 'app/Models/AkunPengguna.php', 'storage/logs/laravel.log', 'database/seeders/AkunPenggunaSeeder.php']);

it('menyediakan semua aset yang dipakai halaman', function (string $route): void {
    $this->seed();
    $halaman = $route === 'login'
        ? $this->get(route($route))
        : masukSebagai(Peran::AdminGudang)->get(route($route));

    preg_match_all('/(?:src|href)="'.preg_quote(url('/'), '/').'\/((?:assets\/|favicon)[^"]+)"/', $halaman->assertOk()->getContent(), $aset);

    expect($aset[1])->not->toBeEmpty()
        ->and($aset[1])->toContain($route === 'login' ? 'assets/images/inventrack-logo.svg' : 'assets/images/inventrack-logo-gelap.svg');

    foreach ($aset[1] as $berkas) {
        expect(public_path($berkas))->toBeFile()->and(filesize(public_path($berkas)))->toBeGreaterThan(0);
    }
})->with(['login', 'stok.index', 'barang-masuk.index']);
