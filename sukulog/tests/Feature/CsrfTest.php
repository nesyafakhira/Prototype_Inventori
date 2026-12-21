<?php

declare(strict_types=1);

use App\Models\AkunPengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('menolak POST tanpa token CSRF', function (): void {
    $this->app['env'] = 'local';

    $this->post(route('login.store'), [
        'username' => 'admin',
        'password' => 'admin123',
    ])->assertStatus(419);
});

it('menolak POST dengan token CSRF yang tidak cocok', function (): void {
    $this->app['env'] = 'local';

    $this->withSession(['_token' => str_repeat('a', 64)])
        ->post(route('login.store'), [
            '_token' => str_repeat('0', 64),
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertStatus(419);
});

it('menolak POST saat token CSRF sesi tidak ada', function (): void {
    $this->app['env'] = 'local';

    $this->post(route('login.store'), [
        '_token' => 'abc',
        'username' => 'admin',
        'password' => 'admin123',
    ])->assertStatus(419);
});

it('menerima POST dengan token CSRF yang cocok', function (): void {
    $this->app['env'] = 'local';
    $akun = AkunPengguna::factory()->adminGudang()->create([
        'username' => 'admin',
        'password' => 'admin123',
    ]);
    $token = str_repeat('b', 64);

    $this->withSession(['_token' => $token])
        ->post(route('login.store'), [
            '_token' => $token,
            'username' => 'admin',
            'password' => 'admin123',
        ])
        ->assertRedirect(route('stok.index'));

    $this->assertAuthenticatedAs($akun);
});
