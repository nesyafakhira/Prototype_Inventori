<?php

declare(strict_types=1);

use App\Enums\Peran;
use App\Models\AkunPengguna;
use App\Services\LoginRateLimiter;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function buatAkun(string $username, string $password, Peran $peran): AkunPengguna
{
    return AkunPengguna::factory()->create([
        'username' => $username,
        'nama_lengkap' => match ($peran) {
            Peran::AdminGudang => 'Andi Pratama',
            Peran::BagianPenjualan => 'Budi Santoso',
            Peran::KepalaGudang => 'Citra Lestari',
        },
        'password' => $password,
        'peran' => $peran,
    ]);
}

it('menampilkan halaman login dengan form dan token CSRF untuk guest', function (): void {
    $response = $this->get(route('login'));

    $response->assertOk()
        ->assertSee('Masuk ke Sistem')
        ->assertSee('name="username"', false)
        ->assertSee('name="password"', false)
        ->assertSee('name="_token"', false)
        ->assertSee('action="'.route('login.store').'"', false);
});

it('mengarahkan pengguna yang sudah login dari halaman login ke beranda perannya', function (): void {
    $admin = AkunPengguna::factory()->adminGudang()->create();

    $this->actingAs($admin)
        ->get(route('login'))
        ->assertRedirect(route('stok.index'));
});

it('mengizinkan login admin gudang dan mengarahkannya ke daftar barang', function (): void {
    $akun = buatAkun('admin', 'admin123', Peran::AdminGudang);

    $response = $this->post(route('login.store'), [
        'username' => 'admin',
        'password' => 'admin123',
    ]);

    $response->assertRedirect(route('stok.index'))
        ->assertSessionHas('success', 'Selamat datang, Andi Pratama (Admin Gudang).');
    $this->assertAuthenticatedAs($akun);
});

it('mengizinkan login bagian penjualan dan mengarahkannya ke barang keluar', function (): void {
    $akun = buatAkun('penjualan', 'penjualan123', Peran::BagianPenjualan);

    $response = $this->post(route('login.store'), [
        'username' => 'penjualan',
        'password' => 'penjualan123',
    ]);

    $response->assertRedirect(route('barang-keluar.index'))
        ->assertSessionHas('success', 'Selamat datang, Budi Santoso (Bagian Penjualan).');
    $this->assertAuthenticatedAs($akun);
});

it('mengizinkan login kepala gudang dan mengarahkannya ke laporan', function (): void {
    $akun = buatAkun('kepala', 'kepala123', Peran::KepalaGudang);

    $response = $this->post(route('login.store'), [
        'username' => 'kepala',
        'password' => 'kepala123',
    ]);

    $response->assertRedirect(route('laporan.index'))
        ->assertSessionHas('success', 'Selamat datang, Citra Lestari (Kepala Gudang).');
    $this->assertAuthenticatedAs($akun);
});

it('memangkas spasi username saat login', function (): void {
    $akun = buatAkun('admin', 'admin123', Peran::AdminGudang);

    $response = $this->post(route('login.store'), [
        'username' => '  admin  ',
        'password' => 'admin123',
    ]);

    $response->assertRedirect(route('stok.index'));
    $this->assertAuthenticatedAs($akun);
});

it('menolak login dengan password salah memakai pesan generik', function (): void {
    buatAkun('admin', 'admin123', Peran::AdminGudang);

    $response = $this->from(route('login'))->post(route('login.store'), [
        'username' => 'admin',
        'password' => 'salah',
    ]);

    $response->assertRedirect(route('login'))
        ->assertSessionHasErrors(['login' => 'Login gagal. Username atau password tidak valid.']);
    $this->assertGuest();
});

it('menolak login dengan username tidak dikenal memakai pesan generik yang sama', function (): void {
    $response = $this->from(route('login'))->post(route('login.store'), [
        'username' => 'tidakada',
        'password' => 'apa saja',
    ]);

    $response->assertRedirect(route('login'))
        ->assertSessionHasErrors(['login' => 'Login gagal. Username atau password tidak valid.']);
    $this->assertGuest();
});

it('memvalidasi username dan password wajib diisi dengan pesan Indonesia', function (): void {
    $response = $this->from(route('login'))->post(route('login.store'), [
        'username' => '',
        'password' => '',
    ]);

    $response->assertRedirect(route('login'))
        ->assertSessionHasErrors([
            'username' => 'Username wajib diisi.',
            'password' => 'Password wajib diisi.',
        ]);
    $this->assertGuest();
});

it('menolak login saat hanya username atau password yang kosong', function (array $input, string $kolom, string $pesan): void {
    buatAkun('admin', 'admin123', Peran::AdminGudang);

    $this->from(route('login'))
        ->post(route('login.store'), $input)
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors([$kolom => $pesan])
        ->assertSessionDoesntHaveErrors(array_values(array_diff(['username', 'password'], [$kolom])));

    $this->assertGuest();
})->with([
    'username kosong' => [['username' => '', 'password' => 'admin123'], 'username', 'Username wajib diisi.'],
    'password kosong' => [['username' => 'admin', 'password' => ''], 'password', 'Password wajib diisi.'],
]);

it('menolak username lebih dari 50 karakter', function (): void {
    $response = $this->from(route('login'))->post(route('login.store'), [
        'username' => str_repeat('a', 51),
        'password' => 'rahasia',
    ]);

    $response->assertRedirect(route('login'))
        ->assertSessionHasErrors(['username' => 'Username maksimal 50 karakter.']);
    $this->assertGuest();
});

it('mengunci akun selama 15 menit setelah 5 kali login gagal berturut-turut', function (): void {
    $akun = buatAkun('admin', 'admin123', Peran::AdminGudang);

    for ($percobaan = 1; $percobaan <= 4; $percobaan++) {
        $this->from(route('login'))
            ->post(route('login.store'), ['username' => 'admin', 'password' => 'salah'])
            ->assertSessionHasErrors(['login' => 'Login gagal. Username atau password tidak valid.']);
    }

    expect($akun->fresh()->gagal_login)->toBe(4);

    $response = $this->from(route('login'))->post(route('login.store'), [
        'username' => 'admin',
        'password' => 'salah',
    ]);

    $response->assertSessionHasErrors([
        'login' => 'Terlalu banyak percobaan login gagal. Coba lagi dalam 15 menit.',
    ]);
    $this->assertGuest();

    $akunSegar = $akun->fresh();
    expect($akunSegar->gagal_login)->toBe(0)
        ->and($akunSegar->terkunci_sampai)->not->toBeNull()
        ->and($akunSegar->terkunci_sampai->getTimestamp())->toBeGreaterThan(now()->getTimestamp());
});

it('menolak password benar selama akun masih terkunci', function (): void {
    $akun = buatAkun('admin', 'admin123', Peran::AdminGudang);
    $akun->forceFill([
        'gagal_login' => 0,
        'terkunci_sampai' => now()->addMinutes(10),
    ])->save();

    $response = $this->from(route('login'))->post(route('login.store'), [
        'username' => 'admin',
        'password' => 'admin123',
    ]);

    $response->assertSessionHasErrors('login');
    expect(session('errors')->first('login'))->toContain('Terlalu banyak percobaan login gagal. Coba lagi dalam');
    $this->assertGuest();
});

it('mengizinkan login kembali setelah masa kunci 15 menit berakhir', function (): void {
    $akun = buatAkun('admin', 'admin123', Peran::AdminGudang);

    for ($percobaan = 1; $percobaan <= 5; $percobaan++) {
        $this->from(route('login'))
            ->post(route('login.store'), ['username' => 'admin', 'password' => 'salah']);
    }

    expect($akun->fresh()->terkunci_sampai)->not->toBeNull();

    $this->travel(15)->minutes();

    $response = $this->post(route('login.store'), [
        'username' => 'admin',
        'password' => 'admin123',
    ]);

    $response->assertRedirect(route('stok.index'));
    $this->assertAuthenticatedAs($akun);
    expect($akun->fresh()->gagal_login)->toBe(0)
        ->and($akun->fresh()->terkunci_sampai)->toBeNull();
});

it('mereset hitungan gagal login saat login berhasil', function (): void {
    $akun = buatAkun('admin', 'admin123', Peran::AdminGudang);

    for ($percobaan = 1; $percobaan <= 3; $percobaan++) {
        $this->from(route('login'))->post(route('login.store'), ['username' => 'admin', 'password' => 'salah']);
    }

    expect($akun->fresh()->gagal_login)->toBe(3)
        ->and($akun->fresh()->terkunci_sampai)->toBeNull();

    $this->post(route('login.store'), ['username' => 'admin', 'password' => 'admin123'])
        ->assertRedirect(route('stok.index'));

    expect($akun->fresh()->gagal_login)->toBe(0)
        ->and($akun->fresh()->terkunci_sampai)->toBeNull();
});

it('meregenerasi ID session setelah login berhasil', function (): void {
    buatAkun('admin', 'admin123', Peran::AdminGudang);

    $this->startSession();
    $idSessionLama = session()->getId();

    $this->post(route('login.store'), [
        'username' => 'admin',
        'password' => 'admin123',
    ])->assertRedirect(route('stok.index'));

    expect(session()->getId())->not->toBe($idSessionLama);
});

it('membatasi percobaan login per IP dan username lewat RateLimiter', function (): void {
    for ($percobaan = 1; $percobaan <= LoginRateLimiter::BATAS_PERCOBAAN; $percobaan++) {
        $this->from(route('login'))
            ->post(route('login.store'), ['username' => 'tidakada', 'password' => 'salah'])
            ->assertSessionHasErrors(['login' => 'Login gagal. Username atau password tidak valid.']);
    }

    $response = $this->from(route('login'))->post(route('login.store'), [
        'username' => 'tidakada',
        'password' => 'salah',
    ]);

    $response->assertSessionHasErrors('login');
    expect(session('errors')->first('login'))
        ->toContain('Terlalu banyak percobaan login. Coba lagi dalam');
});

it('tidak membatasi username lain dari IP yang sama', function (): void {
    for ($percobaan = 1; $percobaan <= LoginRateLimiter::BATAS_PERCOBAAN; $percobaan++) {
        $this->from(route('login'))
            ->post(route('login.store'), ['username' => 'tidakada', 'password' => 'salah']);
    }

    $this->from(route('login'))
        ->post(route('login.store'), ['username' => 'nama-lain', 'password' => 'salah'])
        ->assertSessionHasErrors(['login' => 'Login gagal. Username atau password tidak valid.']);
});

it('menolak POST login tanpa token CSRF di luar lingkungan testing', function (): void {
    $this->app['env'] = 'local';

    $response = $this->post(route('login.store'), [
        'username' => 'admin',
        'password' => 'admin123',
    ]);

    $response->assertStatus(419);
});

it('menampilkan form logout dengan token CSRF di layout aplikasi', function (): void {
    $admin = buatAkun('admin', 'admin123', Peran::AdminGudang);

    $this->actingAs($admin)
        ->get(route('stok.index'))
        ->assertOk()
        ->assertSee('action="'.route('logout').'"', false)
        ->assertSee('name="_token"', false)
        ->assertSee('Andi Pratama');
});

it('logout mengakhiri sesi dan mengarahkan ke halaman login', function (): void {
    $admin = buatAkun('admin', 'admin123', Peran::AdminGudang);

    $response = $this->actingAs($admin)->post(route('logout'));

    $response->assertRedirect(route('login'))
        ->assertSessionHas('success', 'Anda telah logout.');
    $this->assertGuest();
});

it('guest tidak bisa mengakses route logout', function (): void {
    $this->post(route('logout'))->assertRedirect(route('login'));
});
