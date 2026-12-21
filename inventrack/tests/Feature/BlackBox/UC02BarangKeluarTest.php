<?php

declare(strict_types=1);

use App\Enums\Peran;
use App\Models\BarangKeluar;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed();
    masukSebagai(Peran::BagianPenjualan);
    $this->from(route('barang-keluar.index'))->sepertiPeramban = true;
});

it('T-08 menyetujui permintaan yang stoknya cukup', function (): void {
    $halaman = $this->post(route('barang-keluar.ajukan'), isianKeluar());

    $halaman->assertOk()->assertSee('Disetujui: barang keluar No. '.noKeluar().' tercatat. Stok KLS-001 berkurang 5, sisa 55.');

    expect(jumlahD3())->toBe(1)
        ->and(stok('KLS-001'))->toBe(55)
        ->and(BarangKeluar::query()->sole()->nama_peminta)->toBe('Budi Santoso');
});

it('T-09 menolak permintaan yang melebihi stok', function (): void {
    $this->post(route('barang-keluar.ajukan'), isianKeluar(['kode_barang' => 'TRM-002', 'jumlah' => '7']))
        ->assertSee('Ditolak: stok tidak cukup. Diminta 7, stok tersedia 4. Stok tidak berubah.');

    expect(jumlahD3())->toBe(0)->and(stok('TRM-002'))->toBe(4);
});

it('T-10 menolak jumlah negatif', function (): void {
    $this->post(route('barang-keluar.ajukan'), isianKeluar(['jumlah' => '-2']))->assertSee('Jumlah harus lebih dari nol.');

    expect(jumlahD3())->toBe(0);
});

it('T-11 menolak tanggal yang melebihi hari ini', function (): void {
    $this->post(route('barang-keluar.ajukan'), isianKeluar(['tanggal' => '2099-01-01']))
        ->assertSee('Tanggal tidak boleh melebihi hari ini.');

    expect(jumlahD3())->toBe(0);
});

it('T-28 menyetujui jumlah yang sama dengan stok tersedia', function (): void {
    $this->post(route('barang-keluar.ajukan'), isianKeluar(['kode_barang' => 'SPN-001', 'jumlah' => '7']))
        ->assertSee('sisa 0. Status stok sekarang: Habis.');

    expect(stok('SPN-001'))->toBe(0)->and(jumlahD3())->toBe(1);
});

it('T-29 menolak jumlah stok ditambah satu', function (): void {
    $this->post(route('barang-keluar.ajukan'), isianKeluar(['kode_barang' => 'KLS-002', 'jumlah' => '10']))->assertSee('Ditolak');

    expect(stok('KLS-002'))->toBe(9)->and(jumlahD3())->toBe(0);
});

it('T-32 menerima tanggal hari ini dan menolak besok', function (): void {
    $this->post(route('barang-keluar.ajukan'), isianKeluar(['tanggal' => hari(1)]))->assertSee('Tanggal tidak boleh melebihi hari ini.');
    $this->post(route('barang-keluar.ajukan'), isianKeluar(['tanggal' => hari(0)]))->assertSee('Disetujui');

    expect(jumlahD3())->toBe(1);
});

it('T-36 selalu mengambil nama peminta dari akun yang login', function (): void {
    $this->get(route('barang-keluar.index'))->assertSee('id="nama_peminta" readonly', false)->assertSee('value="Budi Santoso"', false);
    $this->post(route('barang-keluar.ajukan'), isianKeluar(['nama_peminta' => 'Nama Lain']))->assertSee('Disetujui');

    expect(BarangKeluar::query()->sole()->nama_peminta)->toBe('Budi Santoso');
});

it('langkah 7 memberi peringatan saat sisa stok mencapai batas minimum', function (): void {
    $this->post(route('barang-keluar.ajukan'), isianKeluar(['kode_barang' => 'TRM-001', 'jumlah' => '7']))
        ->assertSee('sisa 5. Status stok sekarang: Perlu Restok. Barang ini perlu direstok.')
        ->assertSee('alert-warning', false);
});

it('Exc 4a menampilkan pesan pada isian yang tidak valid', function (array $ubah, string $pesan): void {
    $this->post(route('barang-keluar.ajukan'), isianKeluar($ubah))->assertSee($pesan);

    expect(jumlahD3())->toBe(0);
})->with([
    'tanggal kosong' => [['tanggal' => ''], 'Tanggal wajib diisi.'],
    'tanggal mustahil' => [['tanggal' => '2026-02-30'], 'Format tanggal tidak valid.'],
    'barang kosong' => [['kode_barang' => ''], 'Pilih barang yang diminta.'],
    'barang tidak terdaftar' => [['kode_barang' => 'XXX-999'], 'Barang tidak terdaftar di data barang.'],
    'jumlah kosong' => [['jumlah' => ''], 'Jumlah wajib diisi.'],
    'jumlah bukan angka' => [['jumlah' => 'abc'], 'Jumlah harus berupa bilangan bulat.'],
    'jumlah melampaui batas' => [['jumlah' => '2147483648'], 'Jumlah terlalu besar.'],
    'isian berupa array' => [['jumlah' => ['5']], 'Jumlah wajib diisi.'],
]);
