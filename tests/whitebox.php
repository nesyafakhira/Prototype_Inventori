<?php

/*
 * White box testing (basis path) untuk sembilan unit pada Subbab 4.3 laporan: 43 kasus, WB-01 sampai WB-43.
 * Jalankan dari folder Prototype_Inventori:  php tests/whitebox.php --yes
 * Peringatan: skrip membuat ulang basis data dari database.sql sehingga data transaksi terhapus.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip pengujian hanya dapat dijalankan lewat command line.');
}

if (!in_array('--yes', $argv, true)) {
    fwrite(STDERR, "Skrip ini menghapus seluruh data dan membuat ulang basis data dari database.sql.\n");
    fwrite(STDERR, "Jalankan dengan: php tests/whitebox.php --yes\n");
    exit(2);
}

ob_start(); // keluaran ditahan agar fungsi sesi dapat berjalan di CLI

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/fungsi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/barang.php';
require_once __DIR__ . '/../includes/barang_masuk.php';
require_once __DIR__ . '/../includes/barang_keluar.php';
require_once __DIR__ . '/../includes/laporan.php';

function buat_ulang_basis_data(mysqli $koneksi): void
{
    mysqli_multi_query($koneksi, file_get_contents(__DIR__ . '/../database.sql'));
    do {
        $hasil = mysqli_store_result($koneksi);
        if ($hasil instanceof mysqli_result) {
            mysqli_free_result($hasil);
        }
    } while (mysqli_more_results($koneksi) && mysqli_next_result($koneksi));
}

function nilai(mysqli $koneksi, string $sql): mixed
{
    return mysqli_fetch_row(mysqli_query($koneksi, $sql))[0] ?? null;
}

function stok(mysqli $koneksi, string $kode): int
{
    return (int) nilai($koneksi, "SELECT jumlah_stok FROM data_barang WHERE kode_barang = '$kode'");
}

$hasilUji = [];

/** Mencatat satu kasus: keluaran aktual (teks) dibandingkan dengan keluaran yang diharapkan. */
function uji(string $id, string $fungsi, string $jalur, string $harapan, string $aktual): void
{
    global $hasilUji;
    $hasilUji[] = compact('id', 'fungsi', 'jalur', 'harapan', 'aktual') + ['lulus' => $harapan === $aktual];
}

function teks_error(array $error): string
{
    if ($error === []) {
        return '[] (tanpa error)';
    }

    return implode('; ', array_map(fn ($kolom, $pesan) => "$kolom: $pesan", array_keys($error), $error));
}

$koneksi = db_koneksi();
buat_ulang_basis_data($koneksi);

$hariIni = date('Y-m-d');
$besok = date('Y-m-d', strtotime('+1 day'));

// ---------- U1 info_status_stok() - V(G) = 3
$u = 'info_status_stok';
uji('WB-01', $u, '1-2-6', 'Habis', info_status_stok(0, 8)['label']);
uji('WB-02', $u, '1-3-4-6', 'Perlu Restok', info_status_stok(15, 15)['label']);
uji('WB-03', $u, '1-3-5-6', 'Aman', info_status_stok(16, 15)['label']);

// ---------- U2 validasi_jumlah_transaksi() - V(G) = 5
$u = 'validasi_jumlah_transaksi';
uji('WB-04', $u, '1-2-10', 'Jumlah wajib diisi.', validasi_jumlah_transaksi('') ?? 'null');
uji('WB-05', $u, '1-3-4-10', 'Jumlah harus berupa bilangan bulat.', validasi_jumlah_transaksi('abc') ?? 'null');
uji('WB-06', $u, '1-3-5-6-10', 'Jumlah harus lebih dari nol.', validasi_jumlah_transaksi('0') ?? 'null');
uji('WB-07', $u, '1-3-5-7-8-10', 'Jumlah terlalu besar.', validasi_jumlah_transaksi('2147483648') ?? 'null');
uji('WB-08', $u, '1-3-5-7-9-10', 'null', validasi_jumlah_transaksi('1') ?? 'null');

// ---------- U3 validasi_tanggal_transaksi() - V(G) = 5
$u = 'validasi_tanggal_transaksi';
uji('WB-09', $u, '1-2-9', 'Tanggal wajib diisi.', validasi_tanggal_transaksi('') ?? 'null');
uji('WB-10', $u, '1-3-5-9', 'Format tanggal tidak valid.', validasi_tanggal_transaksi('10-12-2026') ?? 'null');
uji('WB-11', $u, '1-3-4-5-9', 'Format tanggal tidak valid.', validasi_tanggal_transaksi('2026-02-30') ?? 'null');
uji('WB-12', $u, '1-3-4-6-7-9', 'Tanggal tidak boleh melebihi hari ini.', validasi_tanggal_transaksi($besok) ?? 'null');
uji('WB-13', $u, '1-3-4-6-8-9', 'null', validasi_tanggal_transaksi($hariIni) ?? 'null');

// ---------- U4 validasi_periode() - V(G) = 6, lima jalur layak
$u = 'validasi_periode';
$periode = fn (string $awal, string $akhir) => teks_error(validasi_periode(['tanggal_awal' => $awal, 'tanggal_akhir' => $akhir]));
uji('WB-14', $u, '1-2-3-5-2-3-5-2-7-8-10', '[] (tanpa error)', $periode('2026-12-01', '2026-12-10'));
uji('WB-15', $u, '1-2-3-4-2-3-5-2-7-10', 'tanggal_awal: Tanggal awal wajib diisi.', $periode('', '2026-12-10'));
uji('WB-16', $u, '1-2-3-5-2-3-5-6-2-7-10', 'tanggal_akhir: Format tanggal akhir tidak valid.', $periode('2026-12-01', '2026-13-01'));
uji('WB-17', $u, '1-2-3-5-2-3-5-2-7-8-9-10', 'tanggal_akhir: Periode tidak valid: tanggal akhir harus sama dengan atau setelah tanggal awal.', $periode('2026-12-10', '2026-12-01'));
uji('WB-18', $u, '1-2-3-5-2-3-4-2-7-10', 'tanggal_akhir: Tanggal akhir wajib diisi.', $periode('2026-12-01', ''));

// ---------- U5 csrf_valid() - V(G) = 4
$u = 'csrf_valid';
$benar = fn (bool $nilai) => $nilai ? 'true' : 'false';
mulai_sesi();
$token = csrf_token();
uji('WB-19', $u, '1-5-6', 'false', $benar(csrf_valid(null)));
unset($_SESSION['csrf_token']);
uji('WB-20', $u, '1-2-5-6', 'false', $benar(csrf_valid('abc')));
$_SESSION['csrf_token'] = $token;
uji('WB-21', $u, '1-2-3-5-6', 'false', $benar(csrf_valid(str_repeat('0', 64))));
uji('WB-22', $u, '1-2-3-4-6', 'true', $benar(csrf_valid($token)));

// ---------- U6 proses_login() - V(G) = 7
$u = 'proses_login';
$akunUji = 'kepala';
$passwordUji = 'uji-' . bin2hex(random_bytes(6));
$hash = password_hash($passwordUji, PASSWORD_DEFAULT);
$siapkan = function (int $gagal, string $kunci) use ($koneksi, $akunUji, $hash): void {
    mysqli_query($koneksi, "UPDATE pengguna SET password_hash = '$hash', gagal_login = $gagal, terkunci_sampai = $kunci WHERE username = '$akunUji'");
};
$login = function (string $username, string $password) use ($koneksi): string {
    $hasil = proses_login($koneksi, $username, $password);

    return $hasil['status'] . ($hasil['status'] === 'terkunci' ? " ({$hasil['sisa_menit']} menit)" : '');
};
$hitungan = fn () => nilai($koneksi, "SELECT CONCAT(gagal_login, IF(terkunci_sampai IS NULL, '/tidak terkunci', '/terkunci')) FROM pengguna WHERE username = '$akunUji'");
uji('WB-23', $u, '1-3-13', 'gagal', $login('', $passwordUji));
uji('WB-24', $u, '1-2-3-13', 'gagal', $login($akunUji, ''));
uji('WB-25', $u, '1-2-4-5-13', 'gagal', $login('tidak_ada', $passwordUji));
$siapkan(0, 'NOW() + INTERVAL 10 MINUTE');
uji('WB-26', $u, '1-2-4-6-7-13', 'terkunci (10 menit)', $login($akunUji, $passwordUji));
$siapkan(0, 'NULL');
uji('WB-27', $u, '1-2-4-6-8-9-11-13', 'gagal; hitungan 1/tidak terkunci', $login($akunUji, 'salah') . '; hitungan ' . $hitungan());
$siapkan(4, 'NULL');
uji('WB-28', $u, '1-2-4-6-8-9-10-13', 'terkunci (15 menit); hitungan 0/terkunci', $login($akunUji, 'salah') . '; hitungan ' . $hitungan());
$siapkan(3, 'NULL');
uji('WB-29', $u, '1-2-4-6-8-12-13', 'berhasil; hitungan 0/tidak terkunci', $login($akunUji, $passwordUji) . '; hitungan ' . $hitungan());

// ---------- U7 proses_barang_keluar() - V(G) = 4
$u = 'proses_barang_keluar';
$keluar = fn (string $kode, string $jumlah, string $peminta = 'Budi Santoso') => ['tanggal' => $hariIni, 'kode_barang' => $kode, 'jumlah' => $jumlah, 'nama_peminta' => $peminta];
$d3 = fn () => (int) nilai($koneksi, 'SELECT COUNT(*) FROM barang_keluar');

$sebelum = $d3();
try {
    proses_barang_keluar($koneksi, $keluar('XXX-999', '1'));
    $aktual = 'tanpa exception';
} catch (Throwable $e) {
    $aktual = get_class($e) . ': ' . $e->getMessage();
}
uji('WB-30', $u, '1-2-3-8-9', 'RuntimeException: Barang XXX-999 tidak ditemukan saat diproses.; D3 0→0', "$aktual; D3 {$sebelum}→" . $d3());

$sebelum = $d3();
$h = proses_barang_keluar($koneksi, $keluar('TRM-002', '5'));
uji('WB-31', $u, '1-2-4-5-9', 'disetujui: false; stok_tersedia: 4; stok 4; D3 0→0',
    'disetujui: ' . $benar($h['disetujui']) . '; stok_tersedia: ' . ($h['stok_tersedia'] ?? '-') . '; stok ' . stok($koneksi, 'TRM-002') . "; D3 {$sebelum}→" . $d3());

$sebelum = $d3();
$h = proses_barang_keluar($koneksi, $keluar('TRM-001', '8'));
uji('WB-32', $u, '1-2-4-6-7-9', 'disetujui true; sisa 4; perlu_restok true; D3 0→1',
    'disetujui ' . $benar($h['disetujui']) . '; sisa ' . ($h['sisa_stok'] ?? '-') . '; perlu_restok ' . $benar($h['perlu_restok'] ?? false) . "; D3 {$sebelum}→" . $d3());

$sebelum = $d3();
$stokAwal = stok($koneksi, 'KLS-001');
try {
    proses_barang_keluar($koneksi, $keluar('KLS-001', '1', str_repeat('A', 150)));
    $aktual = 'tanpa exception';
} catch (Throwable $e) {
    $aktual = get_class($e) . ' (' . $e->getCode() . ')';
}
// Koneksi kedua harus dapat mengunci baris yang sama tanpa menunggu.
$konfigurasi = require __DIR__ . '/../config/config.php';
$koneksiKedua = mysqli_connect($konfigurasi['db_host'], $konfigurasi['db_user'], $konfigurasi['db_pass'], $konfigurasi['db_name'], (int) $konfigurasi['db_port']);
mysqli_query($koneksiKedua, 'SET innodb_lock_wait_timeout = 1');
mysqli_begin_transaction($koneksiKedua);
try {
    mysqli_query($koneksiKedua, "SELECT jumlah_stok FROM data_barang WHERE kode_barang = 'KLS-001' FOR UPDATE");
    $lepas = true;
} catch (mysqli_sql_exception) {
    $lepas = false;
}
mysqli_rollback($koneksiKedua);
mysqli_close($koneksiKedua);
uji('WB-33', $u, '1-2-4-6-8-9', 'mysqli_sql_exception (1406); stok 60→60; D3 1→1; kunci baris dilepas: true',
    "$aktual; stok {$stokAwal}→" . stok($koneksi, 'KLS-001') . "; D3 {$sebelum}→" . $d3() . '; kunci baris dilepas: ' . $benar($lepas));

// ---------- U8 simpan_barang_masuk() - V(G) = 2
$u = 'simpan_barang_masuk';
$masuk = fn (array $ubah = []) => $ubah + ['tanggal' => $hariIni, 'kode_barang' => 'PLM-002', 'jumlah' => '10', 'nama_pemasok' => 'PT Sumber Part', 'no_surat_jalan' => 'SJ-001', 'hasil_pemeriksaan' => 'sesuai'];
$d2 = fn () => (int) nilai($koneksi, 'SELECT COUNT(*) FROM barang_masuk');
$no = simpan_barang_masuk($koneksi, $masuk());
uji('WB-34', $u, '1-2-3-5', 'no transaksi 1; stok 25', "no transaksi $no; stok " . stok($koneksi, 'PLM-002'));
$sebelum = $d2();
try {
    simpan_barang_masuk($koneksi, $masuk(['kode_barang' => 'XXX-999']));
    $aktual = 'tanpa exception';
} catch (Throwable $e) {
    $aktual = get_class($e) . ' (' . $e->getCode() . ($e->getCode() === 1452 ? ' foreign key' : '') . ')';
}
uji('WB-35', $u, '1-2-4-5', 'mysqli_sql_exception (1452 foreign key); D2 1→1', "$aktual; D2 {$sebelum}→" . $d2());

// ---------- U9 validasi_barang_masuk() - V(G) = 8
$u = 'validasi_barang_masuk';
$validasi = fn (array $ubah = []) => teks_error(validasi_barang_masuk($koneksi, $masuk($ubah)));
uji('WB-36', $u, '1-3-5-7-9-11-13-15', '[] (tanpa error)', $validasi());
uji('WB-37', $u, '1-2-3-5-7-9-11-13-15', 'tanggal: Tanggal tidak boleh melebihi hari ini.', $validasi(['tanggal' => $besok]));
uji('WB-38', $u, '1-3-4-7-9-11-13-15', 'kode_barang: Pilih barang yang diterima.', $validasi(['kode_barang' => '']));
uji('WB-39', $u, '1-3-5-6-7-9-11-13-15', 'kode_barang: Barang tidak terdaftar di data barang.', $validasi(['kode_barang' => 'XXX-999']));
uji('WB-40', $u, '1-3-5-7-8-9-11-13-15', 'jumlah: Jumlah harus lebih dari nol.', $validasi(['jumlah' => '-3']));
uji('WB-41', $u, '1-3-5-7-9-10-11-13-15', 'nama_pemasok: Nama pemasok wajib diisi.', $validasi(['nama_pemasok' => '']));
uji('WB-42', $u, '1-3-5-7-9-11-12-13-15', 'no_surat_jalan: Nomor surat jalan maksimal 50 karakter.', $validasi(['no_surat_jalan' => str_repeat('9', 51)]));
uji('WB-43', $u, '1-3-5-7-9-11-13-14-15', 'hasil_pemeriksaan: Pilih hasil pemeriksaan fisik barang.', $validasi(['hasil_pemeriksaan' => 'rusak']));

buat_ulang_basis_data($koneksi);
ob_end_clean();

$lulus = count(array_filter($hasilUji, fn ($baris) => $baris['lulus']));
foreach ($hasilUji as $baris) {
    printf("%s | %s | %s | %s | %s\n", $baris['id'], $baris['fungsi'], $baris['jalur'], $baris['aktual'], $baris['lulus'] ? 'Lulus' : 'GAGAL (harapan: ' . $baris['harapan'] . ')');
}
printf("\n%d dari %d kasus lulus.\n", $lulus, count($hasilUji));
exit($lulus === count($hasilUji) ? 0 : 1);
