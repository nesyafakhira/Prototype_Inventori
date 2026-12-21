<?php

declare(strict_types=1);

use App\Models\AkunPengguna;
use App\Models\DataBarang;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('hanya menampilkan barang yang perlu restok atau habis', function (): void {
    DataBarang::factory()->create([
        'kode_barang' => 'AMN-001',
        'nama_barang' => 'Oli Mesin 10W-40',
        'jumlah_stok' => 20,
        'stok_minimum' => 10,
    ]);
    DataBarang::factory()->create([
        'kode_barang' => 'RST-001',
        'nama_barang' => 'Filter Oli',
        'jumlah_stok' => 5,
        'stok_minimum' => 10,
    ]);
    DataBarang::factory()->create([
        'kode_barang' => 'HBS-001',
        'nama_barang' => 'Minyak Rem DOT 4',
        'jumlah_stok' => 0,
        'stok_minimum' => 8,
    ]);
    $admin = AkunPengguna::factory()->adminGudang()->create();

    $this->actingAs($admin)
        ->get(route('stok.minimum'))
        ->assertOk()
        ->assertSee('Stok Minimum')
        ->assertSee('Filter Oli')
        ->assertSee('Minyak Rem DOT 4')
        ->assertDontSee('Oli Mesin 10W-40')
        ->assertSee('text-bg-warning', false)
        ->assertSee('text-bg-danger', false)
        ->assertViewHas('ringkasan', [
            'perlu_restok' => 1,
            'stok_habis' => 1,
        ])
        ->assertViewHas(
            'daftarBarang',
            static fn ($daftarBarang): bool => $daftarBarang->pluck('kode_barang')->all()
                === ['HBS-001', 'RST-001'],
        );
});

it('menampilkan kekurangan stok untuk setiap barang', function (): void {
    DataBarang::factory()->create([
        'kode_barang' => 'RST-001',
        'nama_barang' => 'Filter Oli',
        'satuan' => 'pcs',
        'jumlah_stok' => 4,
        'stok_minimum' => 10,
    ]);
    DataBarang::factory()->create([
        'kode_barang' => 'HBS-001',
        'nama_barang' => 'Minyak Rem DOT 4',
        'satuan' => 'botol',
        'jumlah_stok' => 0,
        'stok_minimum' => 8,
    ]);
    $admin = AkunPengguna::factory()->adminGudang()->create();

    $this->actingAs($admin)
        ->get(route('stok.minimum'))
        ->assertOk()
        ->assertSee('Kekurangan')
        ->assertSee('6 pcs')
        ->assertSee('8 botol');
});

it('menampilkan pesan kosong saat semua barang aman', function (): void {
    DataBarang::factory()->create([
        'kode_barang' => 'AMN-001',
        'nama_barang' => 'Oli Mesin 10W-40',
        'jumlah_stok' => 20,
        'stok_minimum' => 10,
    ]);
    $admin = AkunPengguna::factory()->adminGudang()->create();

    $this->actingAs($admin)
        ->get(route('stok.minimum'))
        ->assertOk()
        ->assertSee('Semua barang berada di atas stok minimum.')
        ->assertViewHas('ringkasan', [
            'perlu_restok' => 0,
            'stok_habis' => 0,
        ])
        ->assertViewHas(
            'daftarBarang',
            static fn ($daftarBarang): bool => $daftarBarang->isEmpty(),
        );
});
