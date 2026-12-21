<?php

declare(strict_types=1);

use App\Enums\Peran;
use App\Models\AkunPengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('mengarahkan pengguna yang belum login ke halaman login', function (string $namaRoute): void {
    $this->get(route($namaRoute))->assertRedirect(route('login'));
})->with(['stok.index', 'stok.minimum', 'barang-masuk.index', 'barang-keluar.index', 'laporan.index']);

it('mengizinkan admin gudang membuka halaman stok, stok minimum, dan barang masuk', function (string $namaRoute): void {
    $admin = AkunPengguna::factory()->adminGudang()->create();

    $this->actingAs($admin)->get(route($namaRoute))->assertOk();
})->with(['stok.index', 'stok.minimum', 'barang-masuk.index']);

it('menolak admin gudang ke barang keluar dan mengarahkannya ke beranda dengan flash danger', function (): void {
    $admin = AkunPengguna::factory()->adminGudang()->create();

    $this->actingAs($admin)
        ->get(route('barang-keluar.index'))
        ->assertRedirect(route('stok.index'))
        ->assertSessionHas('danger', 'Akses ditolak: peran Admin Gudang tidak berhak membuka halaman tersebut.');
});

it('menolak admin gudang ke laporan dengan pesan akses ditolak', function (): void {
    $admin = AkunPengguna::factory()->adminGudang()->create();

    $this->actingAs($admin)
        ->get(route('laporan.index'))
        ->assertRedirect(route('stok.index'))
        ->assertSessionHas('danger', 'Akses ditolak: peran Admin Gudang tidak berhak membuka halaman tersebut.');
});

it('mengizinkan bagian penjualan membuka barang keluar', function (): void {
    $penjualan = AkunPengguna::factory()->bagianPenjualan()->create();

    $this->actingAs($penjualan)
        ->get(route('barang-keluar.index'))
        ->assertOk()
        ->assertSee('Permintaan Barang Keluar');
});

it('menolak bagian penjualan ke daftar barang dan mengarahkannya ke barang keluar', function (): void {
    $penjualan = AkunPengguna::factory()->bagianPenjualan()->create();

    $this->actingAs($penjualan)
        ->get(route('stok.index'))
        ->assertRedirect(route('barang-keluar.index'))
        ->assertSessionHas(
            'danger',
            'Akses ditolak: peran Bagian Penjualan tidak berhak membuka halaman tersebut.',
        );
});

it('mengizinkan kepala gudang membuka laporan', function (): void {
    $kepala = AkunPengguna::factory()->kepalaGudang()->create();

    $this->actingAs($kepala)
        ->get(route('laporan.index'))
        ->assertOk()
        ->assertSee('Laporan Stok &amp; Mutasi', false);
});

it('menolak kepala gudang ke barang masuk dan mengarahkannya ke laporan', function (): void {
    $kepala = AkunPengguna::factory()->kepalaGudang()->create();

    $this->actingAs($kepala)
        ->get(route('barang-masuk.index'))
        ->assertRedirect(route('laporan.index'))
        ->assertSessionHas(
            'danger',
            'Akses ditolak: peran Kepala Gudang tidak berhak membuka halaman tersebut.',
        );
});

it('mengarahkan root sesuai peran pengguna yang login', function (Peran $peran, string $routeBeranda): void {
    $akun = AkunPengguna::factory()->create(['peran' => $peran]);

    $this->actingAs($akun)
        ->get('/')
        ->assertRedirect(route($routeBeranda));
})->with([
    [Peran::AdminGudang, 'stok.index'],
    [Peran::BagianPenjualan, 'barang-keluar.index'],
    [Peran::KepalaGudang, 'laporan.index'],
]);

it('mengarahkan root ke login untuk guest', function (): void {
    $this->get('/')->assertRedirect(route('login'));
});

it('menampilkan menu navigasi sesuai peran di layout aplikasi', function (): void {
    $admin = AkunPengguna::factory()->adminGudang()->create();

    $this->actingAs($admin)
        ->get(route('stok.index'))
        ->assertOk()
        ->assertSee('Daftar Barang')
        ->assertSee('Stok Minimum')
        ->assertSee('Barang Masuk')
        ->assertDontSee('Permintaan Barang Keluar');

    $penjualan = AkunPengguna::factory()->bagianPenjualan()->create();

    $this->actingAs($penjualan)
        ->get(route('barang-keluar.index'))
        ->assertOk()
        ->assertSee('Permintaan Barang Keluar')
        ->assertDontSee('Daftar Barang');
});

it('menampilkan flash message dari session di layout aplikasi', function (): void {
    $admin = AkunPengguna::factory()->adminGudang()->create();

    $this->actingAs($admin)
        ->withSession(['danger' => 'Contoh pesan kesalahan.'])
        ->get(route('stok.index'))
        ->assertSee('Contoh pesan kesalahan.')
        ->assertSee('alert-danger', false);
});
