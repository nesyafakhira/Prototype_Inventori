<?php

declare(strict_types=1);

use App\Enums\Peran;
use App\Models\BarangMasuk;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed();
    masukSebagai(Peran::AdminGudang);
    $this->from(route('barang-masuk.index'))->sepertiPeramban = true;
});

it('T-04 menyimpan penerimaan valid, menambah stok, dan menampilkan tautan cetak bukti', function (): void {
    $halaman = $this->post(route('barang-masuk.simpan'), isianMasuk(['kode_barang' => 'PLM-002', 'tanggal_kedaluwarsa' => hari(365)]));

    $halaman->assertOk()
        ->assertSee('Barang masuk No. '.noMasuk().' berhasil dicatat. Stok PLM-002 bertambah 10.')
        ->assertSeeInOrder(['Cetak bukti penerimaan', 'Riwayat Barang Masuk', 'PT Sumber Part'])
        ->assertSee(route('barang-masuk.bukti', noMasuk()));

    expect(jumlahD2())->toBe(1)->and(stok('PLM-002'))->toBe(25);
});

it('T-05 menolak penerimaan bila hasil pemeriksaan tidak sesuai', function (): void {
    $this->post(route('barang-masuk.simpan'), isianMasuk(['jumlah' => '5', 'hasil_pemeriksaan' => 'tidak_sesuai']))
        ->assertSee('Penerimaan ditolak karena hasil pemeriksaan tidak sesuai.');

    expect(jumlahD2())->toBe(0)->and(stok('FLT-001'))->toBe(25);
});

it('T-06 menolak jumlah 0', function (): void {
    $this->post(route('barang-masuk.simpan'), isianMasuk(['jumlah' => '0']))->assertSee('Jumlah harus lebih dari nol.');

    expect(jumlahD2())->toBe(0)->and(stok('FLT-001'))->toBe(25);
});

it('T-07 menolak kode barang yang tidak terdaftar', function (): void {
    $this->post(route('barang-masuk.simpan'), isianMasuk(['kode_barang' => 'XXX-999']))
        ->assertSee('Barang tidak terdaftar di data barang.');

    expect(jumlahD2())->toBe(0);
});

it('T-21 menampilkan dan mencetak bukti penerimaan, serta menolak nomor yang tidak ada', function (): void {
    $this->post(route('barang-masuk.simpan'), isianMasuk());

    foreach (['barang-masuk.bukti', 'barang-masuk.cetak'] as $route) {
        $this->get(route($route, noMasuk()))
            ->assertOk()
            ->assertSeeInOrder(['BUKTI PENERIMAAN BARANG', sprintf('BPB-%s-%05d', today()->format('Ymd'), noMasuk())])
            ->assertSeeInOrder([today()->format('d-m-Y'), 'PT Sumber Part', 'SJ-001', 'FLT-001', 'Filter Udara', '10 pcs']);
    }

    $this->get(route('barang-masuk.bukti', noMasuk()))->assertDontSee('window.print()', false);
    $this->get(route('barang-masuk.cetak', noMasuk()))->assertSee('window.print()', false);
    $this->get(route('barang-masuk.bukti', 999999))->assertOk()->assertSee('Transaksi barang masuk tidak ditemukan.');
});

it('T-30 menerima jumlah 1 dan menolak jumlah 0', function (): void {
    $this->post(route('barang-masuk.simpan'), isianMasuk(['jumlah' => '1']))->assertSee('berhasil dicatat');
    $this->post(route('barang-masuk.simpan'), isianMasuk(['jumlah' => '0']))->assertSee('Jumlah harus lebih dari nol.');

    expect(jumlahD2())->toBe(1)->and(stok('FLT-001'))->toBe(26);
});

it('T-31 menolak jumlah yang bukan bilangan bulat', function (mixed $jumlah): void {
    $this->post(route('barang-masuk.simpan'), isianMasuk(['jumlah' => $jumlah]))
        ->assertSee('Jumlah harus berupa bilangan bulat.');

    expect(jumlahD2())->toBe(0);
})->with(['desimal' => '2.5', 'huruf' => 'abc', 'notasi ilmiah' => '1e3']);

it('T-39 membatasi panjang nama pemasok dan nomor surat jalan', function (): void {
    $this->post(route('barang-masuk.simpan'), isianMasuk(['nama_pemasok' => str_repeat('a', 101)]))
        ->assertSee('Nama pemasok maksimal 100 karakter.');
    $this->post(route('barang-masuk.simpan'), isianMasuk(['no_surat_jalan' => str_repeat('9', 51)]))
        ->assertSee('Nomor surat jalan maksimal 50 karakter.');
    expect(jumlahD2())->toBe(0);

    $this->post(route('barang-masuk.simpan'), isianMasuk([
        'nama_pemasok' => str_repeat('a', 100),
        'no_surat_jalan' => str_repeat('9', 50),
    ]))->assertSee('berhasil dicatat');
    expect(jumlahD2())->toBe(1);
});

it('T-40 menampilkan skrip pada nama pemasok sebagai teks biasa', function (): void {
    $skrip = '<script>alert(1)</script>';

    $this->post(route('barang-masuk.simpan'), isianMasuk(['nama_pemasok' => $skrip]))
        ->assertDontSee($skrip, false)
        ->assertSee($skrip);

    expect(BarangMasuk::query()->sole()->nama_pemasok)->toBe($skrip);
});

it('Exc 6a menampilkan pesan pada setiap isian yang kosong', function (): void {
    $this->post(route('barang-masuk.simpan'), [])
        ->assertSee('Tanggal wajib diisi.')
        ->assertSee('Pilih barang yang diterima.')
        ->assertSee('Jumlah wajib diisi.')
        ->assertSee('Nama pemasok wajib diisi.')
        ->assertSee('Nomor surat jalan wajib diisi.')
        ->assertSee('Pilih hasil pemeriksaan fisik barang.');

    expect(jumlahD2())->toBe(0);
});

it('Exc 6a menolak isian berbentuk array tanpa galat sistem', function (): void {
    $this->post(route('barang-masuk.simpan'), array_map(fn (): array => ['x'], isianMasuk()))
        ->assertOk()
        ->assertSee('Tanggal wajib diisi.');

    expect(jumlahD2())->toBe(0);
});

it('Exc 6a mempertahankan isian lama agar tidak perlu diketik ulang', function (): void {
    $this->post(route('barang-masuk.simpan'), isianMasuk(['jumlah' => '0', 'nama_pemasok' => 'CV Maju Bersama']))
        ->assertSee('value="CV Maju Bersama"', false);
});

it('membagi riwayat menjadi beberapa halaman', function (): void {
    BarangMasuk::factory()->count(12)->create(['kode_barang' => 'FLT-001']);

    $this->get(route('barang-masuk.index'))->assertOk()->assertSee('Berikutnya');
    $this->get(route('barang-masuk.index', ['page' => 2]))->assertOk()->assertSee('Sebelumnya');
});
