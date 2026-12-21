<?php

declare(strict_types=1);

use App\Boundaries\Boundary;
use App\Models\DataBarang;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/* Kondisi yang tidak dapat dicapai lewat antarmuka, tetapi harus gagal dengan jelas bila kode diubah. */
it('kurangiStok menolak pengurangan yang membuat stok negatif', function (): void {
    $this->seed();

    expect(fn () => app(DataBarang::class)->kurangiStok('TRM-002', 5))->toThrow(RuntimeException::class, 'Stok TRM-002 gagal dikurangi.')
        ->and(stok('TRM-002'))->toBe(4);
});

it('stok layak tidak dapat dibaca bila isi batch kedaluwarsa belum dimuat', function (): void {
    $this->seed();

    expect(fn () => DataBarang::query()->find('PLM-001')->stok_layak)->toThrow(LogicException::class);
});

it('boundary menolak operasi yang tidak menampilkan apa pun', function (): void {
    $boundary = new class extends Boundary
    {
        public function diam(): void {}
    };

    expect(fn () => $boundary->callAction('diam', []))->toThrow(LogicException::class, 'tidak menghasilkan tampilan');
});
