<?php

declare(strict_types=1);

use App\Enums\StatusStok;
use App\Models\AkunPengguna;
use App\Models\DataBarang;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function siapkanTigaStatusBarang(): void
{
    DataBarang::factory()->create([
        'kode_barang' => 'AMN-001',
        'nama_barang' => 'Oli Mesin 10W-40',
        'kategori' => 'Pelumas',
        'satuan' => 'botol',
        'jumlah_stok' => 20,
        'stok_minimum' => 10,
    ]);
    DataBarang::factory()->create([
        'kode_barang' => 'RST-001',
        'nama_barang' => 'Filter Oli',
        'kategori' => 'Filter',
        'satuan' => 'pcs',
        'jumlah_stok' => 5,
        'stok_minimum' => 10,
    ]);
    DataBarang::factory()->create([
        'kode_barang' => 'HBS-001',
        'nama_barang' => 'Minyak Rem DOT 4',
        'kategori' => 'Rem',
        'satuan' => 'botol',
        'jumlah_stok' => 0,
        'stok_minimum' => 8,
    ]);
}

it('menampilkan daftar stok dengan ringkasan dan badge status', function (): void {
    siapkanTigaStatusBarang();
    $admin = AkunPengguna::factory()->adminGudang()->create();

    $this->actingAs($admin)
        ->get(route('stok.index'))
        ->assertOk()
        ->assertSee('Daftar Barang')
        ->assertSee('AMN-001')
        ->assertSee('Oli Mesin 10W-40')
        ->assertSee('Filter Oli')
        ->assertSee('Minyak Rem DOT 4')
        ->assertSee('text-bg-success', false)
        ->assertSee('text-bg-warning', false)
        ->assertSee('text-bg-danger', false)
        ->assertViewHas('ringkasan', [
            'total_barang' => 3,
            'perlu_restok' => 1,
            'stok_habis' => 1,
        ]);
});

it('menampilkan pesan kosong saat pencarian tidak menemukan barang', function (): void {
    siapkanTigaStatusBarang();
    $admin = AkunPengguna::factory()->adminGudang()->create();

    $this->actingAs($admin)
        ->get(route('stok.index', ['cari' => 'tidak-ada']))
        ->assertOk()
        ->assertSee('Tidak ada barang yang sesuai pencarian.')
        ->assertViewHas(
            'daftarBarang',
            static fn ($daftarBarang): bool => $daftarBarang->isEmpty(),
        );
});

it('mencari barang berdasarkan kode, nama, atau kategori', function (string $kataKunci, array $kodeDiharapkan): void {
    siapkanTigaStatusBarang();
    $admin = AkunPengguna::factory()->adminGudang()->create();

    $this->actingAs($admin)
        ->get(route('stok.index', ['cari' => $kataKunci]))
        ->assertOk()
        ->assertSee($kataKunci)
        ->assertViewHas(
            'daftarBarang',
            static fn ($daftarBarang): bool => $daftarBarang->pluck('kode_barang')->all() === $kodeDiharapkan,
        );
})->with([
    'kode' => ['AMN-001', ['AMN-001']],
    'nama' => ['Filter', ['RST-001']],
    'kategori' => ['Rem', ['HBS-001']],
]);

it('memfilter daftar berdasarkan status stok', function (string $status, array $kodeDiharapkan): void {
    siapkanTigaStatusBarang();
    $admin = AkunPengguna::factory()->adminGudang()->create();

    $this->actingAs($admin)
        ->get(route('stok.index', ['status' => $status]))
        ->assertOk()
        ->assertViewHas('filterStatus', StatusStok::from($status))
        ->assertViewHas(
            'daftarBarang',
            static fn ($daftarBarang): bool => $daftarBarang->pluck('kode_barang')->all() === $kodeDiharapkan,
        );
})->with([
    'aman' => ['aman', ['AMN-001']],
    'perlu_restok' => ['perlu_restok', ['RST-001']],
    'habis' => ['habis', ['HBS-001']],
]);

it('mengabaikan filter status yang tidak dikenal', function (mixed $nilaiStatus): void {
    siapkanTigaStatusBarang();
    $admin = AkunPengguna::factory()->adminGudang()->create();

    $this->actingAs($admin)
        ->get(route('stok.index', ['status' => $nilaiStatus]))
        ->assertOk()
        ->assertViewHas('filterStatus', null)
        ->assertViewHas(
            'daftarBarang',
            static fn ($daftarBarang): bool => $daftarBarang->pluck('kode_barang')->all()
                === ['AMN-001', 'HBS-001', 'RST-001'],
        );
})->with([
    'tidak dikenal' => ['tidak_dikenal'],
    'array' => [['aman']],
]);

it('mengembalikan sebagian hasil pencarian untuk pencarian langsung', function (): void {
    siapkanTigaStatusBarang();
    $admin = AkunPengguna::factory()->adminGudang()->create();

    $this->actingAs($admin)
        ->get(route('stok.index', ['cari' => 'Filter', 'partial' => 1]))
        ->assertOk()
        ->assertSee('Filter Oli')
        ->assertSee('Menampilkan 1 dari 3 barang.')
        ->assertDontSee('Oli Mesin 10W-40')
        ->assertDontSee('Minyak Rem DOT 4')
        ->assertDontSee('<!DOCTYPE html>', false)
        ->assertDontSee('<nav', false);
});

it('menyertakan penanda dan skrip pencarian langsung di halaman daftar barang', function (): void {
    siapkanTigaStatusBarang();
    $admin = AkunPengguna::factory()->adminGudang()->create();

    $this->actingAs($admin)
        ->get(route('stok.index'))
        ->assertOk()
        ->assertSee('id="form-cari-stok"', false)
        ->assertSee('id="hasil-stok"', false)
        ->assertSee('data-live-search', false)
        ->assertSee('assets/js/stok-cari.js', false);
});

it('menggabungkan pencarian dan filter status', function (): void {
    siapkanTigaStatusBarang();
    $admin = AkunPengguna::factory()->adminGudang()->create();

    $this->actingAs($admin)
        ->get(route('stok.index', ['cari' => 'Oli', 'status' => 'aman']))
        ->assertOk()
        ->assertViewHas(
            'daftarBarang',
            static fn ($daftarBarang): bool => $daftarBarang->pluck('kode_barang')->all() === ['AMN-001'],
        );
});

it('menghitung kekurangan stok tanpa nilai negatif', function (): void {
    $aman = DataBarang::factory()->create(['kode_barang' => 'A', 'jumlah_stok' => 20, 'stok_minimum' => 10]);
    $pasMinimum = DataBarang::factory()->create(['kode_barang' => 'B', 'jumlah_stok' => 10, 'stok_minimum' => 10]);
    $kurang = DataBarang::factory()->create(['kode_barang' => 'C', 'jumlah_stok' => 4, 'stok_minimum' => 10]);
    $habis = DataBarang::factory()->create(['kode_barang' => 'D', 'jumlah_stok' => 0, 'stok_minimum' => 8]);

    expect($aman->kekuranganStok())->toBe(0)
        ->and($pasMinimum->kekuranganStok())->toBe(0)
        ->and($kurang->kekuranganStok())->toBe(6)
        ->and($habis->kekuranganStok())->toBe(8);
});
