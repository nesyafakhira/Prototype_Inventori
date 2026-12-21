<?php

declare(strict_types=1);

use App\Boundaries\FormKeluar;
use App\Boundaries\FormMasuk;
use App\Boundaries\HalamanLaporan;
use App\Boundaries\HalamanLogin;
use App\Boundaries\HalamanStok;
use App\Enums\Peran;
use App\Enums\StatusStok;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\KeluarController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MasukController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\StokMinimumController;
use App\Models\AkunPengguna;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\BatchStok;
use App\Models\DataBarang;
use App\Models\PemakaianBatch;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\MessageBag;

/*
 * White box testing (basis path) untuk sembilan operasi control. Nomor jalur mengikuti
 * control flow graph pada docs/PENGUJIAN.md. Boundary diganti mock agar terlihat operasi
 * tampilkan…() mana yang dipanggil pada setiap jalur.
 */
uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed();
    Exceptions::fake();
    $this->tingkatTransaksi = DB::transactionLevel();
});

// ---------------------------------------------------------------- U1 StokMinimumController::tentukanStatus()
it('WB-01..03 U1 tentukanStatus', function (int $stok, int $minimum, StatusStok $harapan): void {
    expect(panggil(app(StokMinimumController::class), 'tentukanStatus', $stok, $minimum))->toBe($harapan);
})->with([
    'WB-01 1-2-6' => [0, 8, StatusStok::Habis],
    'WB-02 1-3-4-6' => [15, 15, StatusStok::PerluRestok],
    'WB-03 1-3-5-6' => [16, 15, StatusStok::Aman],
]);

// ---------------------------------------------------------------- U2 StokController::ambilDataStok()
it('WB-04 U2 ambilDataStok 1-2-8: data gagal diambil', function (): void {
    $this->mock(DataBarang::class)->shouldReceive('cariBarang')->once()
        ->andThrow(new QueryException('mysql', 'select 1', [], new PDOException('Connection refused')));
    $this->mock(HalamanStok::class)->shouldReceive('tampilkanKoneksiGagal')->once();

    app(StokController::class)->ambilDataStok(['cari' => '', 'status' => '']);
});

it('WB-05 U2 ambilDataStok 1-3-4-8: barang tidak ditemukan', function (): void {
    $this->mock(HalamanStok::class)->shouldReceive('tampilkanTidakDitemukan')->once()->with('Tidak ada barang yang sesuai pencarian.');

    app(StokController::class)->ambilDataStok(['cari' => 'ZZZ', 'status' => '']);
});

it('WB-06 U2 ambilDataStok 1-3-5-6-5-7-8: stok ditampilkan', function (): void {
    $this->mock(HalamanStok::class)->shouldReceive('tampilkanStok')->once()->withArgs(
        fn ($daftar, array $ringkasan): bool => $daftar->sole()->status_stok === StatusStok::Habis
            && $ringkasan === ['total_barang' => 1, 'perlu_restok' => 1, 'stok_habis' => 1, 'peringatan_kedaluwarsa' => 0],
    );

    app(StokController::class)->ambilDataStok(['cari' => 'REM-002', 'status' => '']);
});

// ---------------------------------------------------------------- U3 MasukController::validasiPenerimaan()
it('WB-07..10 U3 validasiPenerimaan', function (array $ubah, bool $valid, ?string $kolom): void {
    $control = app(MasukController::class);

    expect(panggil($control, 'validasiPenerimaan', isianMasuk($ubah)))->toBe($valid);

    $pesan = (new ReflectionProperty($control, 'pesan'))->getValue($control);
    expect($pesan->keys())->toBe($kolom === null ? [] : [$kolom]);
})->with([
    'WB-07 1-3-4-6-7-9: barang berkedaluwarsa' => [['kode_barang' => 'REM-002', 'tanggal_kedaluwarsa' => '2099-01-01'], true, null],
    'WB-08 1-3-5-6-7-9: barang tanpa kedaluwarsa' => [[], true, null],
    'WB-09 1-2-6-9: kode kosong' => [['kode_barang' => ''], false, 'kode_barang'],
    'WB-10 1-2-6-7-8-9: kode tidak terdaftar' => [['kode_barang' => 'XXX-999'], false, 'kode_barang'],
]);

// ---------------------------------------------------------------- U4 MasukController::prosesPenerimaan()
it('WB-11 U4 prosesPenerimaan 1-2-10: data tidak valid', function (): void {
    $this->mock(FormMasuk::class)->shouldReceive('tampilkanPesanValidasi')->once()->with(Mockery::type(MessageBag::class));

    app(MasukController::class)->prosesPenerimaan(isianMasuk(['jumlah' => '-3']));

    expect(jumlahD2())->toBe(0);
});

it('WB-12 U4 prosesPenerimaan 1-3-4-10: barang tidak sesuai', function (): void {
    $this->mock(FormMasuk::class)->shouldReceive('tampilkanPenolakan')->once();

    app(MasukController::class)->prosesPenerimaan(isianMasuk(['hasil_pemeriksaan' => 'tidak_sesuai']));

    expect(jumlahD2())->toBe(0)->and(stok('FLT-001'))->toBe(25);
});

it('WB-13 U4 prosesPenerimaan 1-3-5-9-10: penyimpanan gagal lalu rollback', function (): void {
    $this->mock(FormMasuk::class)->shouldReceive('tampilkanPesanGagal')->once();
    // Kegagalan terjadi setelah baris D2 tersimpan, sehingga hanya rollback yang dapat membatalkannya.
    $this->partialMock(BatchStok::class)->shouldReceive('simpanBatch')->once()->andThrow(new RuntimeException('simulasi'));

    app(MasukController::class)->prosesPenerimaan(isianMasuk());

    expect(jumlahD2())->toBe(0)->and(stok('FLT-001'))->toBe(25)->and(DB::transactionLevel())->toBe($this->tingkatTransaksi);
    Exceptions::assertReported(RuntimeException::class);
});

it('WB-14 U4 prosesPenerimaan 1-3-5-6-7-9-10: stok gagal ditambah lalu rollback', function (): void {
    $this->mock(FormMasuk::class)->shouldReceive('tampilkanPesanGagal')->once();
    $this->app->instance(DataBarang::class, new class extends DataBarang
    {
        public function tambahStok(string $kode, int $jumlah): bool
        {
            return false;
        }
    });

    app(MasukController::class)->prosesPenerimaan(isianMasuk());

    expect(jumlahD2())->toBe(0)->and(sisaBatch('FLT-001'))->toBe([25]);
});

it('WB-15 U4 prosesPenerimaan 1-3-5-6-8-10: berhasil', function (): void {
    $this->mock(FormMasuk::class)->shouldReceive('tampilkanBerhasil')->once()->with(Mockery::type('int'));

    app(MasukController::class)->prosesPenerimaan(isianMasuk());

    expect(jumlahD2())->toBe(1)->and(stok('FLT-001'))->toBe(35)->and(sisaBatch('FLT-001'))->toBe([25, 10]);
});

// ---------------------------------------------------------------- U5 KeluarController::prosesPermintaan()
describe('U5 prosesPermintaan', function (): void {
    beforeEach(fn () => masukSebagai(Peran::BagianPenjualan));

    it('WB-16 1-2-10: data tidak valid', function (): void {
        $this->mock(FormKeluar::class)->shouldReceive('tampilkanPesanValidasi')->once();

        app(KeluarController::class)->prosesPermintaan(isianKeluar(['jumlah' => '0']));

        expect(jumlahD3())->toBe(0);
    });

    it('WB-17 1-3-4-10: baris stok gagal dikunci', function (): void {
        $this->mock(FormKeluar::class)->shouldReceive('tampilkanPesanGagal')->once();
        $this->app->instance(DataBarang::class, new class extends DataBarang
        {
            public function kunciStok(string $kode): int
            {
                throw new RuntimeException('simulasi');
            }
        });

        app(KeluarController::class)->prosesPermintaan(isianKeluar());

        expect(jumlahD3())->toBe(0)->and(DB::transactionLevel())->toBe($this->tingkatTransaksi);
    });

    it('WB-18 1-3-5-6-10: stok tidak mencukupi', function (): void {
        $this->mock(FormKeluar::class)->shouldReceive('tampilkanDitolak')->once()->with(4);

        app(KeluarController::class)->prosesPermintaan(isianKeluar(['kode_barang' => 'TRM-002']));

        expect(jumlahD3())->toBe(0)->and(stok('TRM-002'))->toBe(4)->and(DB::transactionLevel())->toBe($this->tingkatTransaksi);
    });

    it('WB-19 1-3-5-7-8-10: penyimpanan gagal lalu rollback', function (): void {
        $this->mock(FormKeluar::class)->shouldReceive('tampilkanPesanGagal')->once();
        // Kegagalan terjadi setelah baris D3 tersimpan dan isi batch berkurang.
        $this->partialMock(PemakaianBatch::class)->shouldReceive('simpanPemakaian')->once()->andThrow(new RuntimeException('simulasi'));

        app(KeluarController::class)->prosesPermintaan(isianKeluar());

        expect(jumlahD3())->toBe(0)->and(stok('KLS-001'))->toBe(60)->and(sisaBatch('KLS-001'))->toBe([20, 40]);
    });

    it('WB-20 1-3-5-7-9-10: disetujui', function (): void {
        $this->mock(FormKeluar::class)->shouldReceive('tampilkanDisetujui')->once()->with(Mockery::type('int'), 4, StatusStok::PerluRestok);

        app(KeluarController::class)->prosesPermintaan(isianKeluar(['kode_barang' => 'TRM-001', 'jumlah' => '8']));

        expect(jumlahD3())->toBe(1)->and(stok('TRM-001'))->toBe(4);
    });
});

// ---------------------------------------------------------------- U6 KeluarController::alokasikanBatch()
it('WB-21..24 U6 alokasikanBatch', function (string $kode, int $jumlah, ?array $sisa): void {
    $no = BarangKeluar::factory()->create(['kode_barang' => $kode])->no_transaksi_keluar;
    $jalankan = fn () => panggil(app(KeluarController::class), 'alokasikanBatch', $no, $kode, $jumlah);

    if ($sisa === null) {
        expect($jalankan)->toThrow(RuntimeException::class, "Batch stok {$kode} tidak mencukupi.");

        return;
    }

    $jalankan();
    expect(sisaBatch($kode))->toBe($sisa)->and((int) PemakaianBatch::query()->sum('jumlah'))->toBe($jumlah);
})->with([
    'WB-21 1-2-6-7-8: tidak ada batch' => ['REM-002', 1, null],
    'WB-22 1-2-3-5-2-6-8: batch terakhir pas' => ['TRM-001', 12, [0]],
    'WB-23 1-2-3-5-2-3-4-6-8: terpenuhi sebelum batch habis' => ['KLS-001', 20, [0, 40]],
    'WB-24 1-2-3-5-2-6-7-8: seluruh batch kurang' => ['TRM-001', 13, null],
]);

// ---------------------------------------------------------------- U7 AuthController::autentikasi()
describe('U7 autentikasi', function (): void {
    beforeEach(function (): void {
        $this->halaman = $this->mock(HalamanLogin::class);
        $this->siapkan = fn (int $gagal, ?string $kunci = null) => AkunPengguna::query()->where('username', 'kepala')
            ->update(['gagal_login' => $gagal, 'terkunci_sampai' => $kunci]);
        $this->akun = fn (): AkunPengguna => AkunPengguna::query()->where('username', 'kepala')->sole();
    });

    it('WB-25 1-2-12: kredensial tidak lengkap', function (string $username, string $password): void {
        $this->halaman->shouldReceive('tampilkanPesanGagal')->once();

        app(AuthController::class)->autentikasi($username, $password);
        $this->assertGuest();
    })->with([['', 'kepala123'], ['kepala', '']]);

    it('WB-26 1-3-4-12: akun tidak ditemukan', function (): void {
        $this->halaman->shouldReceive('tampilkanPesanGagal')->once();

        app(AuthController::class)->autentikasi('tidak_ada', 'kepala123');
        $this->assertGuest();
    });

    it('WB-27 1-3-5-6-12: akun masih terkunci', function (): void {
        $this->freezeSecond();
        ($this->siapkan)(0, now()->addMinutes(10)->toDateTimeString());
        $this->halaman->shouldReceive('tampilkanAkunTerkunci')->once()->with(10);

        app(AuthController::class)->autentikasi('kepala', 'kepala123');
        $this->assertGuest();
    });

    it('WB-28 1-3-5-7-8-10-12: password salah, belum lima kali', function (): void {
        $this->halaman->shouldReceive('tampilkanPesanGagal')->once();

        app(AuthController::class)->autentikasi('kepala', 'salah');
        expect(($this->akun)()->gagal_login)->toBe(1)->and(($this->akun)()->terkunci_sampai)->toBeNull();
    });

    it('WB-29 1-3-5-7-8-9-12: kegagalan kelima mengunci akun', function (): void {
        $this->freezeSecond();
        ($this->siapkan)(4);
        $this->halaman->shouldReceive('tampilkanAkunTerkunci')->once()->with(15);

        app(AuthController::class)->autentikasi('kepala', 'salah');
        expect(($this->akun)()->gagal_login)->toBe(0)
            ->and(($this->akun)()->terkunci_sampai->toDateTimeString())->toBe(now()->addMinutes(15)->toDateTimeString());
    });

    it('WB-30 1-3-5-7-11-12: login berhasil', function (): void {
        ($this->siapkan)(3);
        $this->halaman->shouldReceive('tampilkanMenu')->once()->with(Peran::KepalaGudang);

        app(AuthController::class)->autentikasi('kepala', 'kepala123');
        expect(($this->akun)()->gagal_login)->toBe(0)
            ->and(Auth::user()->username)->toBe('kepala')
            ->and(session('peran'))->toBe('kepala_gudang');
    });
});

// ---------------------------------------------------------------- U8 LaporanController::validasiPeriode()
it('WB-31..33 U8 validasiPeriode', function (string $awal, string $akhir, bool $valid): void {
    expect(panggil(app(LaporanController::class), 'validasiPeriode', $awal, $akhir))->toBe($valid);
})->with([
    'WB-31 1-4: format salah' => ['2026-12-01', '2026-13-01', false],
    'WB-32 1-2-4: valid' => ['2026-12-01', '2026-12-10', true],
    'WB-33 1-2-3-4: terbalik' => ['2026-12-10', '2026-12-01', false],
]);

// ---------------------------------------------------------------- U9 LaporanController::buatLaporan()
describe('U9 buatLaporan', function (): void {
    beforeEach(function (): void {
        $this->jalankan = function (): array {
            $hasil = [];
            $this->mock(HalamanLaporan::class)->shouldReceive('tampilkanLaporan')->once()
                ->andReturnUsing(function (array $laporan) use (&$hasil): void {
                    $hasil = $laporan;
                });
            app(LaporanController::class)->buatLaporan(hari(0), hari(0));

            return $hasil;
        };
    });

    it('WB-34 1-2-13: periode tidak valid', function (): void {
        $this->mock(HalamanLaporan::class)->shouldReceive('tampilkanPesanPeriode')->once();

        app(LaporanController::class)->buatLaporan(hari(0), hari(-1));
    });

    it('WB-35 1-3-5-7-8-7-9-10-12-13: ada barang masuk', function (): void {
        BarangMasuk::factory()->create(['kode_barang' => 'FLT-001', 'jumlah' => 7]);
        $laporan = ($this->jalankan)();

        expect($laporan['total']['masuk'])->toBe(7)->and($laporan['total']['keluar'])->toBe(0)->and($laporan['restok']['daftar'])->toHaveCount(4);
    });

    it('WB-36 1-3-4-5-7-8-7-9-10-12-13: hanya ada barang keluar', function (): void {
        BarangKeluar::factory()->create(['kode_barang' => 'FLT-001', 'jumlah' => 2]);
        $laporan = ($this->jalankan)();

        expect($laporan['total']['masuk'])->toBe(0)->and($laporan['total']['keluar'])->toBe(2);
    });

    it('WB-37 1-3-4-6-7-8-7-9-10-12-13: tanpa transaksi, ada barang perlu restok', function (): void {
        $laporan = ($this->jalankan)();

        expect($laporan['mutasi']['keterangan'])->not->toBeNull()->and($laporan['restok']['keterangan'])->toBeNull();
    });

    it('WB-38 1-3-4-6-7-8-7-9-11-12-13: tanpa transaksi, tanpa barang perlu restok', function (): void {
        DataBarang::query()->update(['jumlah_stok' => 100]);
        $laporan = ($this->jalankan)();

        expect($laporan['restok']['daftar'])->toBeEmpty()->and($laporan['restok']['keterangan'])->not->toBeNull();
    });

    it('WB-39 1-3-4-6-7-9-11-12-13: belum ada data barang', function (): void {
        BatchStok::query()->delete();
        DataBarang::query()->delete();
        $laporan = ($this->jalankan)();

        expect($laporan['stok'])->toBeEmpty()->and($laporan['total'])->toBe(['masuk' => 0, 'keluar' => 0, 'stok' => 0, 'kedaluwarsa' => 0]);
    });
});
