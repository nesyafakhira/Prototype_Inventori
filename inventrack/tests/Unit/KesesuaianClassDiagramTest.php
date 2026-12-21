<?php

declare(strict_types=1);

use App\Enums\Peran;
use App\Enums\StatusStok;
use Illuminate\Support\Collection;

/*
 * Memeriksa kode terhadap Class Diagram (Gambar 4.6.4): 15 kelas, 2 enumerasi, dan 79 operasi
 * beserta visibilitas, nama parameter, dan tipe kembaliannya. Tipe List pada diagram menjadi
 * array atau Collection, sedangkan parameter tambahan di luar diagram hanya boleh di akhir.
 */
const CLASS_DIAGRAM = <<<'DIAGRAM'
    boundary FormMasuk
    + bukaFormMasuk() : void
    + tampilkanForm(daftarBarang) : void
    + isiForm(data) : void
    + tampilkanPesanValidasi(pesan) : void
    + tampilkanBerhasil(noTransaksi) : void
    + bukaBPB(noTransaksi) : void
    + tampilkanBPB(dataTransaksi) : void
    + cetakBPB() : void
    + tampilkanPesanGagal(pesan) : void
    + tampilkanPenolakan(pesan) : void
    boundary FormKeluar
    + bukaFormKeluar() : void
    + tampilkanForm(daftarBarang, namaPeminta) : void
    + ajukanPermintaan(data) : void
    + tampilkanPesanValidasi(pesan) : void
    + tampilkanDisetujui(noTransaksi, sisaStok, statusStok) : void
    + tampilkanPesanGagal(pesan) : void
    + tampilkanDitolak(jumlahStok) : void
    boundary HalamanStok
    + bukaHalamanStok() : void
    + tampilkanStok(daftarBarang, ringkasan) : void
    + tampilkanTidakDitemukan(pesan) : void
    + tampilkanKoneksiGagal(pesan) : void
    + pantauStok(kriteria) : void
    boundary HalamanLaporan
    + bukaHalamanLaporan() : void
    + mintaLaporan(tglAwal, tglAkhir) : void
    + tampilkanPesanPeriode(pesan) : void
    + tampilkanLaporan(laporan) : void
    + cetakLaporan() : void
    - siapkanFormatA4() : void
    boundary HalamanLogin
    + bukaHalamanLogin() : void
    + login(username, password) : void
    + tampilkanAkunTerkunci(sisaMenit) : void
    + tampilkanMenu(peran) : void
    + tampilkanPesanGagal(pesan) : void
    control MasukController [DataBarang, BarangMasuk]
    + siapkanForm() : void
    + prosesPenerimaan(data) : void
    + ambilBPB(noTransaksi) : void
    - validasiPenerimaan(data) : boolean
    - beginTransaction() : void
    - commitTransaction() : void
    - rollbackTransaction() : void
    control KeluarController [DataBarang, BarangKeluar, StokMinimum]
    + siapkanForm() : void
    + prosesPermintaan(data) : void
    - ambilPemintaSesi() : String
    - validasiPermintaan(data) : boolean
    - beginTransaction() : void
    - commitTransaction() : void
    - rollbackTransaction() : void
    control StokController [DataBarang, StokMinimum]
    + ambilDataStok(kriteria) : void
    - hitungRingkasan(daftarBarang) : List
    control LaporanController [DataBarang, BarangMasuk, BarangKeluar, StokMinimum]
    + buatLaporan(tglAwal, tglAkhir) : void
    - validasiPeriode(tglAwal, tglAkhir) : boolean
    - hitungMutasi(rekapMasuk, rekapKeluar) : List
    - tetapkanMutasiNol() : List
    - susunDaftarRestok(daftarBarang) : List
    - tetapkanDaftarRestokKosong() : List
    - susunLaporan(stok, mutasi, restok) : List
    control AuthController [AkunPengguna]
    + autentikasi(username, password) : void
    - validasiKredensial(username, password) : boolean
    - cekStatusKunci(akun) : int
    - verifikasiPassword(password, passwordHash) : boolean
    - buatSesi(idPengguna, peran) : void
    control StokMinimumController [DataBarang]
    + cekStatusStok(kode) : StatusStok
    - tentukanStatus(jumlahStok, stokMinimum) : StatusStok
    entity DataBarang
    + ambilDaftarBarang() : List
    + cekTerdaftar(kode) : boolean
    + tambahStok(kode, jumlah) : boolean
    + kunciStok(kode) : int
    + kurangiStok(kode, jumlah) : int
    + cariBarang(kriteria) : List
    + ambilDataStok(kode) : DataBarang
    entity BarangMasuk
    + simpanTransaksi(data) : int
    + ambilTransaksi(noTransaksi) : BarangMasuk
    + rekapBarangMasuk(tglAwal, tglAkhir) : List
    entity BarangKeluar
    + simpanTransaksi(data) : int
    + rekapBarangKeluar(tglAwal, tglAkhir) : List
    entity AkunPengguna
    + cariAkun(username) : AkunPengguna
    + resetPercobaanGagal(idPengguna) : void
    + tambahPercobaanGagal(idPengguna) : int
    + kunciAkun(idPengguna, durasi) : void
    DIAGRAM;

const NAMESPACE_BCE = ['boundary' => 'App\\Boundaries\\', 'control' => 'App\\Http\\Controllers\\', 'entity' => 'App\\Models\\'];

/** @return array{kelas: array<string, string>, operasi: array<string, array{0: string, 1: string, 2: string, 3: list<string>, 4: string}>} */
function bacaClassDiagram(): array
{
    $hasil = ['kelas' => [], 'operasi' => []];
    $kelas = '';

    foreach (explode("\n", CLASS_DIAGRAM) as $baris) {
        if (preg_match('/^(boundary|control|entity) (\w+)(?: \[(.+)\])?$/', $baris, $cocok)) {
            $kelas = NAMESPACE_BCE[$cocok[1]].$cocok[2];
            $hasil['kelas'][$kelas] = $cocok[3] ?? '';

            continue;
        }

        preg_match('/^([+-]) (\w+)\((.*)\) : (\w+)$/', $baris, $cocok);
        $parameter = $cocok[3] === '' ? [] : explode(', ', $cocok[3]);
        $hasil['operasi'][class_basename($kelas).'::'.$cocok[2]] = [$kelas, $cocok[1], $cocok[2], $parameter, $cocok[4]];
    }

    return $hasil;
}

it('memuat 15 kelas dan 79 operasi seperti pada diagram', function (): void {
    expect(bacaClassDiagram()['kelas'])->toHaveCount(15)->and(bacaClassDiagram()['operasi'])->toHaveCount(79);
});

it('merealisasikan operasi', function (string $kelas, string $visibilitas, string $nama, array $parameter, string $tipe): void {
    $operasi = new ReflectionMethod($kelas, $nama);
    $tipeKembali = $operasi->getReturnType()->getName();

    expect($visibilitas === '+' ? $operasi->isPublic() : $operasi->isPrivate())->toBeTrue()
        ->and(array_slice(array_map(fn (ReflectionParameter $p): string => $p->getName(), $operasi->getParameters()), 0, count($parameter)))->toBe($parameter)
        ->and(match ($tipe) {
            'void' => $tipeKembali === 'void',
            'boolean' => $tipeKembali === 'bool',
            'int' => $tipeKembali === 'int',
            'String' => $tipeKembali === 'string',
            'List' => $tipeKembali === 'array' || is_a($tipeKembali, Collection::class, true),
            'StatusStok' => $tipeKembali === StatusStok::class,
            default => $tipeKembali === 'self' && class_basename($kelas) === $tipe,
        })->toBeTrue();
})->with(bacaClassDiagram()['operasi']);

it('menyimpan referensi private ke entity dan control yang diakses', function (string $kelas, string $relasi): void {
    foreach (explode(', ', $relasi) as $tujuan) {
        $atribut = new ReflectionProperty($kelas, 'm_'.$tujuan);

        expect($atribut->isPrivate())->toBeTrue()
            ->and(class_basename($atribut->getType()->getName()))->toBe($tujuan === 'StokMinimum' ? 'StokMinimumController' : $tujuan);
    }
})->with(fn (): array => array_map(
    static fn (string $kelas, string $relasi): array => [$kelas, $relasi],
    array_keys(array_filter(bacaClassDiagram()['kelas'])),
    array_filter(bacaClassDiagram()['kelas']),
));

it('memiliki literal enumerasi yang sama dengan diagram', function (): void {
    expect(array_column(StatusStok::cases(), 'name'))->toBe(['Aman', 'PerluRestok', 'Habis'])
        ->and(array_column(Peran::cases(), 'value'))->toBe(['admin_gudang', 'bagian_penjualan', 'kepala_gudang']);
});

// Aturan hubungan Boundary–Control–Entity (Tabel 4.5.2).
arch('entity tidak memakai control maupun boundary')->expect('App\Models')->not->toUse(['App\Http', 'App\Boundaries']);
arch('boundary tidak mengakses basis data langsung')->expect('App\Boundaries')->not->toUse(['Illuminate\Support\Facades\DB', 'Illuminate\Database\Eloquent\Model']);
arch('tidak ada sisa kode penelusuran')->expect(['dd', 'dump', 'ray', 'var_dump'])->not->toBeUsed();
