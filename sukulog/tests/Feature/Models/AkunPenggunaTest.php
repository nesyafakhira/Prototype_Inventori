<?php

declare(strict_types=1);

use App\Enums\Peran;
use App\Models\AkunPengguna;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('menggunakan tabel akun_pengguna dan primary key id_pengguna', function (): void {
    $akun = new AkunPengguna;

    expect($akun->getTable())->toBe('akun_pengguna')
        ->and($akun->getKeyName())->toBe('id_pengguna');
});

it('meng-cast peran menjadi enum dan menyembunyikan password', function (): void {
    $akun = AkunPengguna::factory()->adminGudang()->create();

    expect($akun->peran)->toBe(Peran::AdminGudang)
        ->and($akun->toArray())->not->toHaveKey('password')
        ->and($akun->fresh()->peran)->toBe(Peran::AdminGudang);
});

it('meng-hash password saat disimpan', function (): void {
    $akun = AkunPengguna::factory()->create(['password' => 'rahasia123']);

    expect($akun->password)->not->toBe('rahasia123')
        ->and(Hash::check('rahasia123', $akun->password))->toBeTrue();
});

it('menolak peran di luar daftar lewat CHECK constraint', function (): void {
    DB::table('akun_pengguna')->insert([
        'username' => 'aneh',
        'nama_lengkap' => 'Peran Aneh',
        'password' => Hash::make('rahasia'),
        'peran' => 'superadmin',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
})->throws(QueryException::class);
