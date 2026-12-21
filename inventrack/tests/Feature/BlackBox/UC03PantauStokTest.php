<?php

declare(strict_types=1);

use App\Enums\Peran;
use App\Models\DataBarang;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed();
    masukSebagai(Peran::AdminGudang);
});

/** @param  array<string, string>  $kriteria */
function kodeTampil(array $kriteria): array
{
    $data = test()->get(route('stok.cari', $kriteria))->assertOk()->original->getData();

    return isset($data['daftarBarang']) ? $data['daftarBarang']->pluck('kode_barang')->all() : [];
}

it('T-01 menampilkan 11 barang dengan ringkasan 11 jenis, 4 perlu restok, dan 1 habis', function (): void {
    $this->get(route('stok.index'))
        ->assertOk()
        ->assertViewHas('ringkasan', [
            'total_barang' => 11,
            'perlu_restok' => 4,
            'stok_habis' => 1,
            'peringatan_kedaluwarsa' => 1,
        ])
        ->assertSee('4 barang')
        ->assertSee('Menampilkan 11 barang.');
});

it('T-02 menyaring barang perlu restok, termasuk yang habis', function (): void {
    expect(kodeTampil(['status' => 'restok']))->toBe(['FLT-002', 'PLM-002', 'REM-002', 'TRM-002']);
});

it('T-03 menampilkan pesan bila pencarian tanpa hasil', function (): void {
    $this->get(route('stok.cari', ['cari' => 'ZZZ-TIDAK-ADA']))->assertOk()->assertSee('Tidak ada barang yang sesuai pencarian.');
});

it('T-34 menentukan status stok pada nilai batas', function (int $stok, int $minimum, string $status): void {
    DataBarang::factory()->denganBatch($stok > 0 ? [[$stok, hari(0)]] : [])->create(['kode_barang' => 'UJI-001', 'stok_minimum' => $minimum]);

    $barang = $this->get(route('stok.cari', ['cari' => 'UJI-001']))->viewData('daftarBarang')->sole();

    expect($barang->status_stok->label())->toBe($status);
})->with([
    'stok nol' => [0, 5, 'Habis'],
    'sama dengan minimum' => [5, 5, 'Perlu Restok'],
    'minimum ditambah satu' => [6, 5, 'Aman'],
]);

it('T-41 memperlakukan pola SQL injection sebagai kata kunci biasa', function (): void {
    $this->get(route('stok.cari', ['cari' => "' OR '1'='1"]))->assertOk()->assertSee('Tidak ada barang yang sesuai pencarian.');
});

it('mencari berdasarkan kode, nama, dan kategori', function (): void {
    expect(kodeTampil(['cari' => 'PLM-001']))->toBe(['PLM-001'])
        ->and(kodeTampil(['cari' => 'busi']))->toBe(['KLS-001'])
        ->and(kodeTampil(['cari' => 'Transmisi']))->toBe(['TRM-001', 'TRM-002'])
        ->and(kodeTampil(['cari' => 'oli', 'status' => 'restok']))->toBe(['FLT-002', 'PLM-002']);
});

it('menyaring status aman, habis, dan mengabaikan status yang tidak dikenal', function (): void {
    expect(kodeTampil(['status' => 'habis']))->toBe(['REM-002'])
        ->and(kodeTampil(['status' => 'aman']))->toHaveCount(7)
        ->and(kodeTampil(['status' => 'tidak-dikenal']))->toHaveCount(11);
});

it('tidak memperlakukan persen dan garis bawah sebagai wildcard', function (string $karakter): void {
    expect(kodeTampil(['cari' => $karakter]))->toBe([]);
})->with(['%', '_']);

it('hanya mengirim bagian hasil untuk pencarian langsung', function (): void {
    $this->get(route('stok.cari', ['cari' => 'busi', 'sebagian' => 1]))
        ->assertOk()
        ->assertSee('Busi Iridium')
        ->assertDontSee('<html', false);
});

it('tidak mengubah data apa pun', function (): void {
    $sebelum = DataBarang::query()->pluck('jumlah_stok', 'kode_barang')->all();
    kodeTampil(['cari' => 'oli']);

    expect(DataBarang::query()->pluck('jumlah_stok', 'kode_barang')->all())->toBe($sebelum);
});
