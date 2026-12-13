<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/barang.php';
require_once __DIR__ . '/../includes/barang_masuk.php';
require_once __DIR__ . '/../includes/barang_keluar.php';
require_once __DIR__ . '/../includes/laporan.php';

$koneksi = db_koneksi();

//create ulang basis data (dari database.sql)
function reset_basis_data(mysqli $koneksi, string $pathSql): void
{
    if (!file_exists($pathSql)) {
        throw new RuntimeException('File database.sql tidak ditemukan di: ' . $pathSql);
    }

    $sql = file_get_contents($pathSql);
    if ($sql === false) {
        throw new RuntimeException('Gagal membaca file database.sql.');
    }

    mysqli_query($koneksi, 'SET FOREIGN_KEY_CHECKS = 0');
    $hasilTabel = mysqli_query($koneksi, 'SHOW TABLES');
    while ($row = mysqli_fetch_array($hasilTabel)) {
        mysqli_query($koneksi, "DROP TABLE IF EXISTS `{$row[0]}`");
    }
    mysqli_query($koneksi, 'SET FOREIGN_KEY_CHECKS = 1');

    if (!mysqli_multi_query($koneksi, $sql)) {
        throw new RuntimeException('Gagal mengeksekusi database.sql: ' . mysqli_error($koneksi));
    }

    do {
        if ($res = mysqli_store_result($koneksi)) {
            mysqli_free_result($res);
        }
    } while (mysqli_more_results($koneksi) && mysqli_next_result($koneksi));

    if (mysqli_errno($koneksi)) {
        throw new RuntimeException('Error saat import database.sql: ' . mysqli_error($koneksi));
    }
}

reset_basis_data($koneksi, __DIR__ . '/../database.sql');

// Ambil sampel data awal dari database hasil reset untuk kebutuhan pengujian
$daftarAwal    = ambil_daftar_barang($koneksi);
$sampelBarang  = $daftarAwal[0] ?? null;
$kodeValid     = $sampelBarang['kode_barang'] ?? 'BRG-001';
$stokAwalValid = (int) ($sampelBarang['jumlah_stok'] ?? 10);

// Ambil salah satu username valid dari tabel pengguna untuk pengujian login
$resUser       = mysqli_query($koneksi, 'SELECT username FROM pengguna LIMIT 1');
$rowUser       = $resUser ? mysqli_fetch_assoc($resUser) : null;
$usernameValid = $rowUser['username'] ?? 'admin';

// =========================================================================
// 2. RUNNER PENGUJIAN BASIS PATH
// =========================================================================
$laporanUji = [];
$totalPass  = 0;
$totalFail  = 0;

function uji_path(string $kodeTc, string $fungsi, string $jalur, bool $hasil): void
{
    global $laporanUji, $totalPass, $totalFail;

    if ($hasil) {
        $totalPass++;
        $status = 'PASS';
    } else {
        $totalFail++;
        $status = 'FAIL';
    }

    $laporanUji[] = [
        'kode'   => $kodeTc,
        'fungsi' => $fungsi,
        'jalur'  => $jalur,
        'status' => $status,
    ];
}

// =========================================================================
// 3. EKSEKUSI 43 KASUS UJI BASIS PATH PADA 9 FUNGSI
// =========================================================================

// -------------------------------------------------------------------------
// FUNGSI 1: verifikasi_login() [includes/auth.php] — 4 Basis Path (V(G) = 4)
// -------------------------------------------------------------------------
uji_path(
    'TC-01',
    'verifikasi_login()',
    'Path 1: Username kosong ($username === "")',
    verifikasi_login($koneksi, '', 'rahasia123') === null
);
uji_path(
    'TC-02',
    'verifikasi_login()',
    'Path 2: Password kosong ($password === "")',
    verifikasi_login($koneksi, $usernameValid, '') === null
);
uji_path(
    'TC-03',
    'verifikasi_login()',
    'Path 3: Username tidak ditemukan di database ($akun === null)',
    verifikasi_login($koneksi, 'pengguna_tidak_terdaftar_xyz', 'rahasia123') === null
);
uji_path(
    'TC-04',
    'verifikasi_login()',
    'Path 4: Username ditemukan namun password tidak cocok (!password_verify)',
    verifikasi_login($koneksi, $usernameValid, 'password_pasti_salah_999') === null
);

// -------------------------------------------------------------------------
// FUNGSI 2: ambil_daftar_barang() [includes/barang.php] — 4 Basis Path (V(G) = 4)
// -------------------------------------------------------------------------
$resB1 = ambil_daftar_barang($koneksi, '', false);
uji_path(
    'TC-05',
    'ambil_daftar_barang()',
    'Path 1: Tanpa kata kunci dan tanpa filter restok (semua barang)',
    is_array($resB1) && count($resB1) === count($daftarAwal)
);

$resB2 = ambil_daftar_barang($koneksi, $kodeValid, false);
uji_path(
    'TC-06',
    'ambil_daftar_barang()',
    'Path 2: Dengan kata kunci pencarian ($kataKunci !== "")',
    is_array($resB2) && count($resB2) >= 1
);

$resB3 = ambil_daftar_barang($koneksi, '', true);
uji_path(
    'TC-07',
    'ambil_daftar_barang()',
    'Path 3: Tanpa kata kunci dengan filter perlu restok ($hanyaPerluRestok === true)',
    is_array($resB3)
);

$resB4 = ambil_daftar_barang($koneksi, 'KATA_KUNCI_TIDAK_ADA_XYZ', true);
uji_path(
    'TC-08',
    'ambil_daftar_barang()',
    'Path 4: Kombinasi kata kunci dan filter perlu restok',
    is_array($resB4) && count($resB4) === 0
);

// -------------------------------------------------------------------------
// FUNGSI 3: validasi_tanggal_transaksi() [includes/fungsi.php] — 4 Basis Path (V(G) = 4)
// -------------------------------------------------------------------------
uji_path(
    'TC-09',
    'validasi_tanggal_transaksi()',
    'Path 1: Tanggal kosong ($tanggal === "")',
    validasi_tanggal_transaksi('') === 'Tanggal wajib diisi.'
);
uji_path(
    'TC-10',
    'validasi_tanggal_transaksi()',
    'Path 2: Format tanggal atau kalender tidak valid (mis. 2026-02-30)',
    validasi_tanggal_transaksi('2026-02-30') === 'Format tanggal tidak valid.'
);
$besok = date('Y-m-d', strtotime('+1 day'));
uji_path(
    'TC-11',
    'validasi_tanggal_transaksi()',
    'Path 3: Tanggal melebihi hari ini ($tanggal > date("Y-m-d"))',
    validasi_tanggal_transaksi($besok) === 'Tanggal tidak boleh melebihi hari ini.'
);
uji_path(
    'TC-12',
    'validasi_tanggal_transaksi()',
    'Path 4: Tanggal valid (hari ini atau sebelumnya)',
    validasi_tanggal_transaksi(date('Y-m-d')) === null
);

// -------------------------------------------------------------------------
// FUNGSI 4: validasi_jumlah_transaksi() [includes/fungsi.php] — 5 Basis Path (V(G) = 5)
// -------------------------------------------------------------------------
uji_path(
    'TC-13',
    'validasi_jumlah_transaksi()',
    'Path 1: Jumlah kosong ($jumlah === "")',
    validasi_jumlah_transaksi('') === 'Jumlah wajib diisi.'
);
uji_path(
    'TC-14',
    'validasi_jumlah_transaksi()',
    'Path 2: Jumlah bukan bilangan bulat (mis. "abc" atau "12.5")',
    validasi_jumlah_transaksi('12.5') === 'Jumlah harus berupa bilangan bulat.'
);
uji_path(
    'TC-15',
    'validasi_jumlah_transaksi()',
    'Path 3: Jumlah nol atau negatif ($angka <= 0)',
    validasi_jumlah_transaksi('0') === 'Jumlah harus lebih dari nol.'
);
uji_path(
    'TC-16',
    'validasi_jumlah_transaksi()',
    'Path 4: Jumlah melebihi batas integer maksimum ($angka > 2147483647)',
    validasi_jumlah_transaksi('99999999999') === 'Jumlah terlalu besar.'
);
uji_path(
    'TC-17',
    'validasi_jumlah_transaksi()',
    'Path 5: Jumlah bilangan bulat positif valid',
    validasi_jumlah_transaksi('5') === null
);

// -------------------------------------------------------------------------
// FUNGSI 5: validasi_barang_masuk() [includes/barang_masuk.php] — 8 Basis Path (V(G) = 8)
// -------------------------------------------------------------------------
$baseMasuk = [
    'tanggal'           => date('Y-m-d'),
    'kode_barang'       => $kodeValid,
    'jumlah'            => '5',
    'nama_pemasok'      => 'PT Suku Cadang Nusantara',
    'no_surat_jalan'    => 'SJ-2026-001',
    'hasil_pemeriksaan' => 'sesuai',
];

uji_path(
    'TC-18',
    'validasi_barang_masuk()',
    'Path 1: Tanggal tidak valid',
    isset(validasi_barang_masuk($koneksi, ['tanggal' => ''] + $baseMasuk)['tanggal'])
);
uji_path(
    'TC-19',
    'validasi_barang_masuk()',
    'Path 2: Kode barang kosong',
    isset(validasi_barang_masuk($koneksi, ['kode_barang' => ''] + $baseMasuk)['kode_barang'])
);
uji_path(
    'TC-20',
    'validasi_barang_masuk()',
    'Path 3: Kode barang tidak terdaftar di tabel data_barang',
    isset(validasi_barang_masuk($koneksi, ['kode_barang' => 'KODE-PALSU-999'] + $baseMasuk)['kode_barang'])
);
uji_path(
    'TC-21',
    'validasi_barang_masuk()',
    'Path 4: Jumlah barang masuk tidak valid',
    isset(validasi_barang_masuk($koneksi, ['jumlah' => '-2'] + $baseMasuk)['jumlah'])
);
uji_path(
    'TC-22',
    'validasi_barang_masuk()',
    'Path 5: Nama pemasok kosong atau melebihi 100 karakter',
    isset(validasi_barang_masuk($koneksi, ['nama_pemasok' => ''] + $baseMasuk)['nama_pemasok'])
);
uji_path(
    'TC-23',
    'validasi_barang_masuk()',
    'Path 6: Nomor surat jalan kosong atau melebihi 50 karakter',
    isset(validasi_barang_masuk($koneksi, ['no_surat_jalan' => ''] + $baseMasuk)['no_surat_jalan'])
);
uji_path(
    'TC-24',
    'validasi_barang_masuk()',
    'Path 7: Hasil pemeriksaan fisik tidak valid (bukan sesuai/tidak_sesuai)',
    isset(validasi_barang_masuk($koneksi, ['hasil_pemeriksaan' => ''] + $baseMasuk)['hasil_pemeriksaan'])
);
uji_path(
    'TC-25',
    'validasi_barang_masuk()',
    'Path 8: Seluruh input barang masuk valid ($error === [])',
    validasi_barang_masuk($koneksi, $baseMasuk) === []
);

// -------------------------------------------------------------------------
// FUNGSI 6: simpan_barang_masuk() [includes/barang_masuk.php] — 2 Basis Path (V(G) = 2)
// -------------------------------------------------------------------------
$noTrxMasuk = simpan_barang_masuk($koneksi, $baseMasuk);
$cekStokSetelahMasuk = ambil_stok_untuk_diperbarui($koneksi, $kodeValid);
uji_path(
    'TC-26',
    'simpan_barang_masuk()',
    'Path 1: Transaksi simpan barang masuk berhasil & stok bertambah (commit)',
    $noTrxMasuk > 0 && ($cekStokSetelahMasuk['jumlah_stok'] === $stokAwalValid + 5)
);

$gagalSimpanMasuk = false;
try {
    simpan_barang_masuk($koneksi, ['kode_barang' => 'KODE-TIDAK-ADA'] + $baseMasuk);
} catch (Throwable $e) {
    $gagalSimpanMasuk = true;
}
uji_path(
    'TC-27',
    'simpan_barang_masuk()',
    'Path 2: Gagal insert/update stok memicu rollback dan melempar exception',
    $gagalSimpanMasuk === true
);

// -------------------------------------------------------------------------
// FUNGSI 7: validasi_barang_keluar() [includes/barang_keluar.php] — 6 Basis Path (V(G) = 6)
// -------------------------------------------------------------------------
$baseKeluar = [
    'tanggal'      => date('Y-m-d'),
    'kode_barang'  => $kodeValid,
    'jumlah'       => '2',
    'nama_peminta' => 'Divisi Servis Utama',
];

uji_path(
    'TC-28',
    'validasi_barang_keluar()',
    'Path 1: Tanggal transaksi keluar tidak valid',
    isset(validasi_barang_keluar($koneksi, ['tanggal' => ''] + $baseKeluar)['tanggal'])
);
uji_path(
    'TC-29',
    'validasi_barang_keluar()',
    'Path 2: Kode barang kosong',
    isset(validasi_barang_keluar($koneksi, ['kode_barang' => ''] + $baseKeluar)['kode_barang'])
);
uji_path(
    'TC-30',
    'validasi_barang_keluar()',
    'Path 3: Kode barang tidak terdaftar di data_barang',
    isset(validasi_barang_keluar($koneksi, ['kode_barang' => 'KODE-PALSU-888'] + $baseKeluar)['kode_barang'])
);
uji_path(
    'TC-31',
    'validasi_barang_keluar()',
    'Path 4: Jumlah permintaan keluar tidak valid',
    isset(validasi_barang_keluar($koneksi, ['jumlah' => '0'] + $baseKeluar)['jumlah'])
);
uji_path(
    'TC-32',
    'validasi_barang_keluar()',
    'Path 5: Nama peminta kosong atau melebihi 100 karakter',
    isset(validasi_barang_keluar($koneksi, ['nama_peminta' => ''] + $baseKeluar)['nama_peminta'])
);
uji_path(
    'TC-33',
    'validasi_barang_keluar()',
    'Path 6: Seluruh input permintaan barang keluar valid ($error === [])',
    validasi_barang_keluar($koneksi, $baseKeluar) === []
);

// -------------------------------------------------------------------------
// FUNGSI 8: proses_barang_keluar() [includes/barang_keluar.php] — 4 Basis Path (V(G) = 4)
// -------------------------------------------------------------------------
$gagalBarangNull = false;
try {
    proses_barang_keluar($koneksi, ['kode_barang' => 'KODE-HILANG-777'] + $baseKeluar);
} catch (RuntimeException $e) {
    $gagalBarangNull = true;
}
uji_path(
    'TC-34',
    'proses_barang_keluar()',
    'Path 1: Barang tidak ditemukan saat lock FOR UPDATE ($stok === null)',
    $gagalBarangNull === true
);

$resKeluarTolak = proses_barang_keluar($koneksi, ['jumlah' => '999999'] + $baseKeluar);
uji_path(
    'TC-35',
    'proses_barang_keluar()',
    'Path 2: Jumlah melebihi stok tersedia ($jumlah > $stok["jumlah_stok"]) -> rollback & ditolak',
    isset($resKeluarTolak['disetujui']) && $resKeluarTolak['disetujui'] === false
);

$resKeluarSetuju = proses_barang_keluar($koneksi, $baseKeluar);
uji_path(
    'TC-36',
    'proses_barang_keluar()',
    'Path 3: Stok mencukupi -> transaksi dicatat, stok berkurang, dan commit berhasil',
    isset($resKeluarSetuju['disetujui']) && $resKeluarSetuju['disetujui'] === true && $resKeluarSetuju['no_transaksi'] > 0
);

// Simulasikan exception saat query insert gagal (mis. tanggal melanggar tipe/constraint atau koneksi ditutup sementara)
// Menggunakan kode barang dengan panjang melebihi kolom FK untuk memicu SQLException & catch(Throwable)
$gagalCatchKeluar = false;
try {
    // Masukkan barang sementara lalu paksa error dengan mematikan FK check dan menghapus parent saat transaksi,
    // atau picu error SQL pada statement insert dengan tanggal invalid di strict mode
    proses_barang_keluar($koneksi, ['tanggal' => 'bukan-tanggal'] + $baseKeluar);
} catch (Throwable $e) {
    $gagalCatchKeluar = true;
}
uji_path(
    'TC-37',
    'proses_barang_keluar()',
    'Path 4: Terjadi eksepsi SQL saat proses transaksi -> masuk blok catch & rollback',
    $gagalCatchKeluar === true
);

// -------------------------------------------------------------------------
// FUNGSI 9: validasi_periode() & susun_laporan() [includes/laporan.php] — 6 Basis Path
// -------------------------------------------------------------------------
uji_path(
    'TC-38',
    'validasi_periode()',
    'Path 1: Tanggal awal atau tanggal akhir kosong',
    isset(validasi_periode(['tanggal_awal' => '', 'tanggal_akhir' => date('Y-m-d')])['tanggal_awal'])
);
uji_path(
    'TC-39',
    'validasi_periode()',
    'Path 2: Format tanggal awal atau tanggal akhir tidak valid',
    isset(validasi_periode(['tanggal_awal' => '2026-13-45', 'tanggal_akhir' => date('Y-m-d')])['tanggal_awal'])
);
uji_path(
    'TC-40',
    'validasi_periode()',
    'Path 3: Tanggal awal lebih besar dari tanggal akhir ($awal > $akhir)',
    isset(validasi_periode(['tanggal_awal' => '2026-12-31', 'tanggal_akhir' => '2026-01-01'])['tanggal_akhir'])
);
uji_path(
    'TC-41',
    'validasi_periode()',
    'Path 4: Periode laporan valid ($error === [])',
    validasi_periode(['tanggal_awal' => '2026-01-01', 'tanggal_akhir' => date('Y-m-d')]) === []
);

// Uji susun_laporan() untuk cabang barang perlu restok vs aman
mysqli_query($koneksi, "UPDATE data_barang SET jumlah_stok = 0 WHERE kode_barang = '" . mysqli_real_escape_string($koneksi, $kodeValid) . "'");
$laporanRestok = susun_laporan($koneksi, date('Y-m-01'), date('Y-m-d'));
uji_path(
    'TC-42',
    'susun_laporan()',
    'Path 5: Terdapat barang dengan stok <= stok_minimum (masuk daftar peringatan restok)',
    count($laporanRestok['peringatan']) >= 1 && isset($laporanRestok['peringatan'][0]['kekurangan'])
);

// Kembalikan stok jauh di atas minimum untuk menguji cabang stok aman
mysqli_query($koneksi, "UPDATE data_barang SET jumlah_stok = stok_minimum + 50");
$laporanAman = susun_laporan($koneksi, date('Y-m-01'), date('Y-m-d'));
uji_path(
    'TC-43',
    'susun_laporan()',
    'Path 6: Seluruh barang memiliki stok > stok_minimum (daftar peringatan kosong)',
    count($laporanAman['peringatan']) === 0 && count($laporanAman['baris']) >= 1
);

// Reset ulang basis data di akhir pengujian agar data aplikasi kembali bersih seperti semula
reset_basis_data($koneksi, __DIR__ . '/../database.sql');

// =========================================================================
// 4. TAMPILKAN HASIL PENGUJIAN
// =========================================================================
$isCli = (PHP_SAPI === 'cli');

if ($isCli) {
    echo "=== HASIL WHITE BOX TESTING (BASIS PATH) ===\n";
    echo "Total Kasus Uji: " . count($laporanUji) . " | PASS: {$totalPass} | FAIL: {$totalFail}\n\n";
    foreach ($laporanUji as $item) {
        echo "[{$item['status']}] {$item['kode']} - {$item['fungsi']} : {$item['jalur']}\n";
    }
    exit($totalFail > 0 ? 1 : 0);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>White Box Testing - Basis Path (43 Kasus Uji)</title>
    <link rel="stylesheet" href="../assets/vendor/bootstrap/css/bootstrap.min.css">
</head>
<body class="bg-light py-4">
<div class="container">
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Hasil White Box Testing (Basis Path) — Bab 4.3</h5>
            <span class="badge bg-light text-dark">Database Direset Otomatis</span>
        </div>
        <div class="card-body">
            <div class="row text-center mb-3">
                <div class="col-md-4">
                    <div class="border rounded p-2 bg-white">
                        <div class="small text-muted">Total Kasus Uji</div>
                        <div class="fs-4 fw-bold"><?= count($laporanUji) ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="border rounded p-2 bg-white">
                        <div class="small text-muted">Berhasil (PASS)</div>
                        <div class="fs-4 fw-bold text-success"><?= $totalPass ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="border rounded p-2 bg-white">
                        <div class="small text-muted">Gagal (FAIL)</div>
                        <div class="fs-4 fw-bold text-danger"><?= $totalFail ?></div>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-striped table-sm align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th style="width: 80px;">Kode</th>
                            <th style="width: 230px;">Fungsi Diuji</th>
                            <th>Jalur Eksekusi (Basis Path)</th>
                            <th style="width: 90px;" class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($laporanUji as $row): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($row['kode']) ?></td>
                                <td><code><?= e($row['fungsi']) ?></code></td>
                                <td><?= e($row['jalur']) ?></td>
                                <td class="text-center">
                                    <span class="badge <?= $row['status'] === 'PASS' ? 'text-bg-success' : 'text-bg-danger' ?>">
                                        <?= e($row['status']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>