<?php

declare(strict_types=1);

use App\Enums\Peran;
use App\Models\AkunPengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

const PESAN_LOGIN_GAGAL = 'Login gagal. Username atau password tidak valid.';

beforeEach(function (): void {
    $this->seed();
    $this->sepertiPeramban = true;
});

/** @return array<string, string> */
function kredensial(string $username, string $password): array
{
    return ['username' => $username, 'password' => $password];
}

it('T-14 mengarahkan Admin Gudang ke Daftar Barang dengan menunya', function (): void {
    $this->post(route('login.kirim'), kredensial('admin', 'admin123'))
        ->assertViewIs('stok.index')
        ->assertSee('Selamat datang, Andi Pratama (Admin Gudang).')
        ->assertSeeInOrder(['Daftar Barang', 'Barang Masuk'])
        ->assertDontSee('Permintaan Barang Keluar')
        ->assertDontSee('Laporan Stok & Mutasi');
});

it('T-15 mengarahkan Bagian Penjualan dan Kepala Gudang ke halamannya', function (string $username, string $tampilan, string $menu): void {
    $this->post(route('login.kirim'), kredensial($username, $username.'123'))->assertViewIs($tampilan)->assertSee($menu);
})->with([
    ['penjualan', 'barang-keluar.index', 'Permintaan Barang Keluar'],
    ['kepala', 'laporan.index', 'Laporan Stok & Mutasi'],
]);

it('T-16 memberi pesan umum yang sama untuk setiap kredensial yang salah', function (string $username, string $password): void {
    $this->post(route('login.kirim'), kredensial($username, $password))->assertViewIs('auth.login')->assertSee(PESAN_LOGIN_GAGAL);
    $this->assertGuest();
})->with([
    'password salah' => ['admin', 'salah'],
    'username tidak terdaftar' => ['tidak_ada', 'admin123'],
    'username kosong (Exc 4a)' => ['', 'admin123'],
    'password kosong (Exc 4a)' => ['admin', ''],
]);

it('T-17 mengarahkan pengunjung yang belum login ke halaman login', function (string $route): void {
    $this->get(route($route))->assertViewIs('auth.login')->assertSee('Silakan login terlebih dahulu.');
})->with(['stok.index', 'stok.cari', 'barang-masuk.index', 'barang-keluar.index', 'laporan.index', 'laporan.hasil', 'laporan.cetak']);

it('T-18 menolak halaman di luar hak akses peran', function (Peran $peran, string $route, string $beranda): void {
    masukSebagai($peran)->get(route($route, $route === 'barang-masuk.bukti' ? 1 : []))
        ->assertViewIs($beranda)
        ->assertSee('Akses ditolak: peran '.$peran->label().' tidak berhak membuka halaman tersebut.');
})->with([
    [Peran::AdminGudang, 'barang-keluar.index', 'stok.index'],
    [Peran::AdminGudang, 'laporan.index', 'stok.index'],
    [Peran::BagianPenjualan, 'stok.index', 'barang-keluar.index'],
    [Peran::BagianPenjualan, 'barang-masuk.index', 'barang-keluar.index'],
    [Peran::BagianPenjualan, 'laporan.index', 'barang-keluar.index'],
    [Peran::KepalaGudang, 'stok.index', 'laporan.index'],
    [Peran::KepalaGudang, 'barang-masuk.bukti', 'laporan.index'],
    [Peran::KepalaGudang, 'barang-keluar.index', 'laporan.index'],
]);

it('T-18 mengarahkan pengguna yang sudah login dari halaman login dan alamat utama ke berandanya', function (string $alamat): void {
    masukSebagai(Peran::AdminGudang)->get($alamat)->assertViewIs('stok.index');
})->with(['/login', '/']);

it('T-19 menolak kiriman formulir di luar hak akses peran', function (): void {
    masukSebagai(Peran::KepalaGudang)->post(route('barang-masuk.simpan'), isianMasuk())->assertViewIs('laporan.index');
    masukSebagai(Peran::AdminGudang)->post(route('barang-keluar.ajukan'), isianKeluar())->assertViewIs('stok.index');

    expect(jumlahD2())->toBe(0)->and(jumlahD3())->toBe(0);
});

it('T-20 logout mengakhiri sesi dan menampilkan pesan', function (): void {
    masukSebagai(Peran::AdminGudang)->post(route('logout'))->assertViewIs('auth.login')->assertSee('Anda telah logout.');
    $this->assertGuest();
    $this->get(route('barang-masuk.index'))->assertViewIs('auth.login');
});

it('T-35 mengunci akun 15 menit setelah lima kali gagal dan membukanya kembali', function (): void {
    for ($ke = 1; $ke <= 4; $ke++) {
        $this->post(route('login.kirim'), kredensial('kepala', 'salah'))->assertSee(PESAN_LOGIN_GAGAL);
    }

    $this->post(route('login.kirim'), kredensial('kepala', 'salah'))->assertSee('Coba lagi dalam 15 menit.');
    $this->post(route('login.kirim'), kredensial('kepala', 'kepala123'))->assertSee('Terlalu banyak percobaan login gagal.');
    $this->assertGuest();

    $this->travel(15)->minutes();
    $this->post(route('login.kirim'), kredensial('kepala', 'kepala123'))->assertViewIs('laporan.index');

    $akun = AkunPengguna::query()->where('username', 'kepala')->sole();
    expect($akun->gagal_login)->toBe(0)->and($akun->terkunci_sampai)->toBeNull();
});

it('T-37 tidak menampilkan akun contoh di halaman login', function (): void {
    $this->get(route('login'))->assertOk()->assertDontSee('admin123')->assertDontSee('penjualan123')->assertDontSee('kepala123');
});

it('S-1 memberi atribut HttpOnly dan SameSite=Lax pada cookie sesi', function (): void {
    $cookie = $this->get(route('login'))->getCookie('inventrack-session', false);

    expect($cookie->isHttpOnly())->toBeTrue()->and($cookie->getSameSite())->toBe('lax');
});

it('S-2 mengganti ID sesi saat login', function (): void {
    $this->get(route('login'));
    $sebelum = session()->getId();
    $this->post(route('login.kirim'), kredensial('admin', 'admin123'));

    expect(session()->getId())->not->toBe($sebelum);
});

it('S-3 menolak login dengan token CSRF palsu', function (): void {
    $this->app['env'] = 'local';

    $this->from(route('login'))->withSession(['_token' => 'token-asli'])
        ->post(route('login.kirim'), kredensial('admin', 'admin123') + ['_token' => 'token-palsu'])
        ->assertSee('Sesi formulir sudah tidak berlaku. Silakan coba login lagi.');
    $this->assertGuest();
});

it('S-4 menolak logout lewat GET', function (): void {
    masukSebagai(Peran::AdminGudang)->get('/logout')->assertStatus(405);
    $this->assertAuthenticated();
});

it('S-5 membatasi percobaan login beruntun untuk username yang tidak terdaftar', function (): void {
    for ($ke = 1; $ke <= 10; $ke++) {
        $this->post(route('login.kirim'), kredensial('tidak_ada', 'salah'))->assertSee(PESAN_LOGIN_GAGAL);
    }

    $this->post(route('login.kirim'), kredensial('tidak_ada', 'salah'))->assertSee('Terlalu banyak percobaan login. Coba lagi dalam');
});

it('S-6 menyimpan password sebagai hash bcrypt', function (): void {
    expect(AkunPengguna::query()->pluck('password_hash')->every(fn (string $hash): bool => str_starts_with($hash, '$2y$')))->toBeTrue();
});
