<?php

declare(strict_types=1);

use App\Enums\Peran;
use App\Models\BatchStok;
use App\Models\DataBarang;
use App\Models\PemakaianBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed();
    $this->sepertiPeramban = true;
});

/**
 * @param  list<array{0: int, 1: string, 2?: string}>  $daftarBatch
 * @return list<int> nomor batch sesuai urutan dibuat
 */
function barangUji(array $daftarBatch, int $minimum = 0): array
{
    DataBarang::factory()->denganBatch($daftarBatch)->create(['kode_barang' => 'UJI-001', 'stok_minimum' => $minimum]);

    return BatchStok::query()->where('kode_barang', 'UJI-001')->orderBy('id_batch')->pluck('id_batch')->all();
}

function minta(int $jumlah): TestResponse
{
    return masukSebagai(Peran::BagianPenjualan)
        ->post(route('barang-keluar.ajukan'), isianKeluar(['kode_barang' => 'UJI-001', 'jumlah' => (string) $jumlah]));
}

/** @return array<int, int> nomor batch => jumlah, sesuai urutan pengambilan */
function pemakaian(): array
{
    return PemakaianBatch::query()->orderBy('id_pemakaian')->pluck('jumlah', 'id_batch')->all();
}

it('T-42 FIFO: barang tanpa kedaluwarsa keluar dari batch yang masuk paling lama', function (): void {
    [$baru, $lama, $tengah] = barangUji([[10, hari(-5)], [10, hari(-30)], [10, hari(-20)]]);

    minta(25)->assertSee('sisa 5');

    expect(pemakaian())->toBe([$lama => 10, $tengah => 10, $baru => 5])->and(sisaBatch('UJI-001'))->toBe([5, 0, 0]);
});

it('T-43 FIFO: tanggal masuk sama diurutkan menurut nomor batch', function (): void {
    [$pertama, $kedua] = barangUji([[10, hari(-5)], [10, hari(-5)]]);

    minta(12);

    expect(pemakaian())->toBe([$pertama => 10, $kedua => 2]);
});

it('T-44 barang berkedaluwarsa keluar dari tanggal kedaluwarsa terdekat walau masuk belakangan', function (): void {
    [$masukDulu, $masukBelakangan] = barangUji([[10, hari(-30), hari(300)], [10, hari(-5), hari(60)]]);

    minta(12);

    expect(pemakaian())->toBe([$masukBelakangan => 10, $masukDulu => 2]);
});

it('T-45 tanggal kedaluwarsa sama kembali mengikuti FIFO', function (): void {
    [$baru, $lama] = barangUji([[10, hari(-5), hari(90)], [10, hari(-30), hari(90)]]);

    minta(11);

    expect(pemakaian())->toBe([$lama => 10, $baru => 1]);
});

it('T-46 batch kedaluwarsa tidak dikeluarkan dan tidak dihitung sebagai stok tersedia', function (): void {
    [$kedaluwarsa, $layak] = barangUji([[10, hari(-300), hari(-1)], [10, hari(-5), hari(90)]]);

    minta(11)->assertSee('Ditolak: stok tidak cukup. Diminta 11, stok tersedia 10.');
    expect(jumlahD3())->toBe(0);

    minta(10)->assertSee('Disetujui')->assertSee('sisa 0. Status stok sekarang: Habis.');
    expect(pemakaian())->toBe([$layak => 10])
        ->and(BatchStok::query()->find($kedaluwarsa)->jumlah_sisa)->toBe(10)
        ->and(stok('UJI-001'))->toBe(10);
});

it('T-47 batch masih boleh keluar pada hari kedaluwarsanya, tidak pada hari berikutnya', function (int $selisihHari, string $hasil): void {
    barangUji([[10, hari(-100), hari($selisihHari)]]);

    minta(1)->assertSee($hasil);
})->with(['hari ini' => [0, 'Disetujui'], 'kemarin' => [-1, 'Ditolak: stok tidak cukup. Diminta 1, stok tersedia 0.']]);

it('T-48 mewajibkan tanggal kedaluwarsa untuk barang yang memilikinya', function (string $tanggal, string $pesan): void {
    masukSebagai(Peran::AdminGudang)->from(route('barang-masuk.index'))
        ->post(route('barang-masuk.simpan'), isianMasuk(['kode_barang' => 'REM-002', 'tanggal_kedaluwarsa' => $tanggal]))
        ->assertSee($pesan);

    expect(jumlahD2())->toBe(0)->and(stok('REM-002'))->toBe(0);
})->with([
    'kosong' => ['', 'Tanggal kedaluwarsa wajib diisi untuk barang ini.'],
    'format salah' => ['31-12-2030', 'Format tanggal kedaluwarsa tidak valid.'],
    'tanggal mustahil' => ['2030-02-30', 'Format tanggal kedaluwarsa tidak valid.'],
]);

it('T-49 menolak barang yang kedaluwarsa hari ini dan menerima yang kedaluwarsa besok', function (): void {
    $kirim = fn (string $tanggal) => masukSebagai(Peran::AdminGudang)->from(route('barang-masuk.index'))
        ->post(route('barang-masuk.simpan'), isianMasuk(['kode_barang' => 'REM-002', 'tanggal_kedaluwarsa' => $tanggal]));

    $kirim(hari(0))->assertSee('Barang kedaluwarsa tidak boleh diterima.');
    expect(jumlahD2())->toBe(0);

    $kirim(hari(1))->assertSee('berhasil dicatat');
    expect(BatchStok::query()->where('kode_barang', 'REM-002')->sole()->tanggal_kedaluwarsa->toDateString())->toBe(hari(1));
});

it('T-50 barang tanpa kedaluwarsa disimpan tanpa tanggal dan menolak tanggal yang dipaksakan', function (): void {
    $kirim = fn (string $tanggal) => masukSebagai(Peran::AdminGudang)->from(route('barang-masuk.index'))
        ->post(route('barang-masuk.simpan'), isianMasuk(['tanggal_kedaluwarsa' => $tanggal]));

    $kirim(hari(90))->assertSee('Barang ini tidak memiliki tanggal kedaluwarsa.');
    expect(jumlahD2())->toBe(0);

    $kirim('')->assertSee('berhasil dicatat');
    expect(BatchStok::query()->where('no_transaksi_masuk', noMasuk())->sole()->tanggal_kedaluwarsa)->toBeNull();
});

it('T-51 menghitung status stok dari barang yang masih layak', function (): void {
    barangUji([[50, hari(-300), hari(-1)], [3, hari(-5), hari(90)]], minimum: 5);

    $barang = masukSebagai(Peran::AdminGudang)->get(route('stok.cari', ['cari' => 'UJI-001']))
        ->assertSee('+50 kedaluwarsa')
        ->assertSee('tidak dapat dikeluarkan')
        ->viewData('daftarBarang')->sole();

    expect($barang->stok_layak)->toBe(3)->and($barang->status_stok->label())->toBe('Perlu Restok');
});

it('T-52 memberi peringatan mulai 30 hari sebelum kedaluwarsa', function (int $selisihHari, bool $diperingatkan): void {
    BatchStok::query()->delete();
    barangUji([[10, hari(-100), hari($selisihHari)]]);

    $halaman = masukSebagai(Peran::AdminGudang)->get(route('stok.cari', ['status' => 'kedaluwarsa']))->assertOk();
    $diperingatkan
        ? $halaman->assertSee('UJI-001')->assertSee('Menampilkan 1 barang.')
        : $halaman->assertSee('Tidak ada barang yang sesuai pencarian.');

    $laporan = masukSebagai(Peran::KepalaGudang)
        ->get(route('laporan.hasil', ['tanggal_awal' => hari(0), 'tanggal_akhir' => hari(0)]))->viewData('laporan');
    expect($laporan['kedaluwarsa']->count())->toBe($diperingatkan ? 1 : 0);
})->with(['31 hari lagi' => [31, false], '30 hari lagi' => [30, true], 'hari ini' => [0, true], 'sudah lewat' => [-1, true]]);

it('T-53 mencantumkan tanggal kedaluwarsa pada bukti penerimaan', function (): void {
    masukSebagai(Peran::AdminGudang);
    $this->post(route('barang-masuk.simpan'), isianMasuk(['kode_barang' => 'REM-002', 'tanggal_kedaluwarsa' => '2031-05-17']));
    $this->post(route('barang-masuk.simpan'), isianMasuk());

    $this->get(route('barang-masuk.bukti', noMasuk() - 1))->assertSee('17-05-2031');
    $this->get(route('barang-masuk.bukti', noMasuk()))->assertSee('Tanpa kedaluwarsa');
});

it('T-54 menjaga total isi batch selalu sama dengan jumlah stok', function (): void {
    foreach ([['masuk', 7], ['keluar', 28], ['masuk', 3], ['keluar', 6], ['keluar', 99], ['keluar', 1]] as [$arah, $jumlah]) {
        $arah === 'masuk'
            ? masukSebagai(Peran::AdminGudang)->post(route('barang-masuk.simpan'), isianMasuk(['jumlah' => (string) $jumlah]))
            : masukSebagai(Peran::BagianPenjualan)->post(route('barang-keluar.ajukan'), isianKeluar(['kode_barang' => 'FLT-001', 'jumlah' => (string) $jumlah]));

        expect(array_sum(sisaBatch('FLT-001')))->toBe(stok('FLT-001'));
    }

    expect(stok('FLT-001'))->toBe(0)->and(jumlahD2())->toBe(2)->and(jumlahD3())->toBe(3);
});
