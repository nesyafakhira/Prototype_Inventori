<?php

declare(strict_types=1);

use App\Models\AkunPengguna;
use App\Models\BarangMasuk;
use App\Models\BatchStok;
use App\Models\DataBarang;
use App\Services\Dto\CatatBarangMasukData;
use App\Services\FifoInventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function siapkanBarangMasukDenganBatch(string $kodeBarang = 'PLM-001', int $stok = 10, int $minimum = 5): DataBarang
{
    $barang = DataBarang::factory()->create([
        'kode_barang' => $kodeBarang,
        'nama_barang' => 'Oli Mesin 10W-40',
        'kategori' => 'Pelumas',
        'satuan' => 'botol',
        'jumlah_stok' => $stok,
        'stok_minimum' => $minimum,
    ]);

    if ($stok > 0) {
        BatchStok::factory()->create([
            'kode_barang' => $kodeBarang,
            'no_transaksi_masuk' => null,
            'tanggal_masuk' => '2026-12-01',
            'jumlah_awal' => $stok,
            'jumlah_sisa' => $stok,
        ]);
    }

    return $barang;
}

it('menampilkan halaman barang masuk dengan formulir dan riwayat', function (): void {
    $admin = AkunPengguna::factory()->adminGudang()->create(['nama_lengkap' => 'Andi Pratama']);
    siapkanBarangMasukDenganBatch();
    BarangMasuk::factory()->create([
        'kode_barang' => 'PLM-001',
        'tanggal' => '2026-12-10',
        'jumlah' => 5,
        'nama_pemasok' => 'CV Maju Bersama',
        'no_surat_jalan' => 'SJ-100',
    ]);

    $this->actingAs($admin)
        ->get(route('barang-masuk.index'))
        ->assertOk()
        ->assertSee('Formulir Penerimaan Barang')
        ->assertSee('PLM-001')
        ->assertSee('Oli Mesin 10W-40')
        ->assertSee('CV Maju Bersama')
        ->assertSee('SJ-100')
        ->assertSee('action="'.route('barang-masuk.store').'"', false)
        ->assertSee('name="_token"', false)
        ->assertSee('Cetak');
});

it('menyimpan barang masuk yang sesuai, membuat batch, dan menambah stok', function (): void {
    $admin = AkunPengguna::factory()->adminGudang()->create();
    $barang = siapkanBarangMasukDenganBatch();

    $response = $this->actingAs($admin)->post(route('barang-masuk.store'), [
        'tanggal' => now()->toDateString(),
        'kode_barang' => 'PLM-001',
        'jumlah' => 7,
        'nama_pemasok' => 'CV Sumber Jaya',
        'no_surat_jalan' => 'SJ-001',
        'hasil_pemeriksaan' => 'sesuai',
    ]);

    $response->assertRedirect(route('barang-masuk.index'));

    $masuk = BarangMasuk::query()->sole();

    $response->assertSessionHas(
        'success',
        sprintf('Barang masuk No. %d berhasil dicatat. Stok PLM-001 bertambah 7.', $masuk->no_transaksi_masuk),
    );

    $batch = BatchStok::query()->where('no_transaksi_masuk', $masuk->no_transaksi_masuk)->sole();
    $barangSegar = $barang->fresh();

    expect($masuk->tanggal->toDateString())->toBe(now()->toDateString())
        ->and($masuk->jumlah)->toBe(7)
        ->and($masuk->nama_pemasok)->toBe('CV Sumber Jaya')
        ->and($masuk->no_surat_jalan)->toBe('SJ-001')
        ->and($batch->jumlah_awal)->toBe(7)
        ->and($batch->jumlah_sisa)->toBe(7)
        ->and($barangSegar->jumlah_stok)->toBe(17)
        ->and((int) BatchStok::query()->where('kode_barang', 'PLM-001')->sum('jumlah_sisa'))
        ->toBe($barangSegar->jumlah_stok);
});

it('menolak penerimaan dengan hasil pemeriksaan tidak sesuai tanpa mengubah stok', function (): void {
    $admin = AkunPengguna::factory()->adminGudang()->create();
    $barang = siapkanBarangMasukDenganBatch();

    $response = $this->actingAs($admin)->post(route('barang-masuk.store'), [
        'tanggal' => now()->toDateString(),
        'kode_barang' => 'PLM-001',
        'jumlah' => 7,
        'nama_pemasok' => 'CV Sumber Jaya',
        'no_surat_jalan' => 'SJ-001',
        'hasil_pemeriksaan' => 'tidak_sesuai',
    ]);

    $response->assertRedirect(route('barang-masuk.index'))
        ->assertSessionHas(
            'danger',
            'Penerimaan ditolak karena hasil pemeriksaan tidak sesuai. '
            .'Transaksi tidak dicatat dan stok tidak berubah.',
        );

    expect(BarangMasuk::query()->count())->toBe(0)
        ->and(BatchStok::query()->count())->toBe(1)
        ->and(BatchStok::query()->sole()->jumlah_sisa)->toBe(10)
        ->and($barang->fresh()->jumlah_stok)->toBe(10);
});

it('memvalidasi input barang masuk dengan pesan Indonesia', function (array $override, string $kolom, string $pesan): void {
    $admin = AkunPengguna::factory()->adminGudang()->create();
    $barang = siapkanBarangMasukDenganBatch();

    $pengiriman = array_merge([
        'tanggal' => now()->toDateString(),
        'kode_barang' => 'PLM-001',
        'jumlah' => 5,
        'nama_pemasok' => 'CV Maju Bersama',
        'no_surat_jalan' => 'SJ-100',
        'hasil_pemeriksaan' => 'sesuai',
    ], $override);

    $this->actingAs($admin)
        ->from(route('barang-masuk.index'))
        ->post(route('barang-masuk.store'), $pengiriman)
        ->assertRedirect(route('barang-masuk.index'))
        ->assertSessionHasErrors([$kolom => $pesan]);

    expect(BarangMasuk::query()->count())->toBe(0)
        ->and(BatchStok::query()->count())->toBe(1)
        ->and($barang->fresh()->jumlah_stok)->toBe(10);
})->with([
    'tanggal wajib' => [['tanggal' => ''], 'tanggal', 'Tanggal wajib diisi.'],
    'tanggal format' => [['tanggal' => '10-12-2026'], 'tanggal', 'Format tanggal tidak valid.'],
    'tanggal kalender tidak ada' => [['tanggal' => '2026-02-30'], 'tanggal', 'Format tanggal tidak valid.'],
    'tanggal masa depan' => [['tanggal' => now()->addDay()->toDateString()], 'tanggal', 'Tanggal tidak boleh melebihi hari ini.'],
    'kode barang wajib' => [['kode_barang' => ''], 'kode_barang', 'Pilih barang yang diterima.'],
    'kode barang tidak terdaftar' => [['kode_barang' => 'XXX-999'], 'kode_barang', 'Barang tidak terdaftar di data barang.'],
    'jumlah wajib' => [['jumlah' => ''], 'jumlah', 'Jumlah wajib diisi.'],
    'jumlah nol' => [['jumlah' => 0], 'jumlah', 'Jumlah harus lebih dari nol.'],
    'jumlah negatif' => [['jumlah' => -3], 'jumlah', 'Jumlah harus lebih dari nol.'],
    'jumlah bukan angka' => [['jumlah' => 'abc'], 'jumlah', 'Jumlah harus berupa bilangan bulat.'],
    'jumlah terlalu besar' => [['jumlah' => 2147483648], 'jumlah', 'Jumlah terlalu besar.'],
    'nama pemasok wajib' => [['nama_pemasok' => ''], 'nama_pemasok', 'Nama pemasok wajib diisi.'],
    'nama pemasok terlalu panjang' => [['nama_pemasok' => str_repeat('a', 101)], 'nama_pemasok', 'Nama pemasok maksimal 100 karakter.'],
    'nomor surat jalan wajib' => [['no_surat_jalan' => ''], 'no_surat_jalan', 'Nomor surat jalan wajib diisi.'],
    'nomor surat jalan terlalu panjang' => [['no_surat_jalan' => str_repeat('a', 51)], 'no_surat_jalan', 'Nomor surat jalan maksimal 50 karakter.'],
    'hasil pemeriksaan wajib' => [['hasil_pemeriksaan' => ''], 'hasil_pemeriksaan', 'Pilih hasil pemeriksaan fisik barang.'],
    'hasil pemeriksaan tidak dikenal' => [['hasil_pemeriksaan' => 'rusak'], 'hasil_pemeriksaan', 'Pilih hasil pemeriksaan fisik barang.'],
]);

it('menampilkan bukti penerimaan barang yang siap dicetak', function (): void {
    $admin = AkunPengguna::factory()->adminGudang()->create(['nama_lengkap' => 'Andi Pratama']);
    siapkanBarangMasukDenganBatch(stok: 0);

    $masuk = app(FifoInventoryService::class)->catatBarangMasuk(new CatatBarangMasukData(
        tanggal: '2026-12-15',
        kodeBarang: 'PLM-001',
        jumlah: 7,
        namaPemasok: 'CV Sumber Jaya',
        noSuratJalan: 'SJ-001',
    ));

    $nomorBukti = sprintf('BPB-20261215-%05d', $masuk->no_transaksi_masuk);

    $this->actingAs($admin)
        ->get(route('barang-masuk.bukti', ['barangMasuk' => $masuk->no_transaksi_masuk]))
        ->assertOk()
        ->assertSee('BUKTI PENERIMAAN BARANG')
        ->assertSee($nomorBukti)
        ->assertSee('15-12-2026')
        ->assertSee('CV Sumber Jaya')
        ->assertSee('SJ-001')
        ->assertSee('Oli Mesin 10W-40')
        ->assertSee('7 botol')
        ->assertSee('Andi Pratama')
        ->assertSee('window.print()', false)
        ->assertSee(route('barang-masuk.index'), false);
});

it('mengembalikan 404 untuk bukti transaksi yang tidak ada', function (): void {
    $admin = AkunPengguna::factory()->adminGudang()->create();

    $this->actingAs($admin)
        ->get('/barang-masuk/999999/bukti')
        ->assertNotFound();
});

it('mengarahkan guest ke login saat membuka atau menyimpan barang masuk', function (): void {
    $this->get(route('barang-masuk.index'))->assertRedirect(route('login'));
    $this->post(route('barang-masuk.store'), [])->assertRedirect(route('login'));
});
