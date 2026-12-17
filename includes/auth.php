<?php

/*
 * UC-05 Login dan pembatasan hak akses per peran.
 * Peran objek rancangan: :AuthController (fungsi di file ini) dan :AkunPengguna (tabel pengguna).
 */

require_once __DIR__ . '/fungsi.php';

const PERAN_ADMIN_GUDANG     = 'admin_gudang';
const PERAN_BAGIAN_PENJUALAN = 'bagian_penjualan';
const PERAN_KEPALA_GUDANG    = 'kepala_gudang';

const BATAS_LOGIN_GAGAL  = 5;
const MENIT_KUNCI_LOGIN  = 15;

/**
 * Hak akses per peran (BR-10):
 * Admin Gudang: UC-01, UC-03; Bagian Penjualan: UC-02; Kepala Gudang: UC-04.
 */
function daftar_peran(): array
{
    return [
        PERAN_ADMIN_GUDANG => [
            'label' => 'Admin Gudang',
            'menu'  => [
                'barang'       => ['label' => 'Daftar Barang', 'url' => 'index.php'],
                'barang_masuk' => ['label' => 'Barang Masuk', 'url' => 'barang_masuk.php'],
            ],
        ],
        PERAN_BAGIAN_PENJUALAN => [
            'label' => 'Bagian Penjualan',
            'menu'  => [
                'barang_keluar' => ['label' => 'Permintaan Barang Keluar', 'url' => 'barang_keluar.php'],
            ],
        ],
        PERAN_KEPALA_GUDANG => [
            'label' => 'Kepala Gudang',
            'menu'  => [
                'laporan' => ['label' => 'Laporan Stok & Mutasi', 'url' => 'laporan.php'],
            ],
        ],
    ];
}

function label_peran(string $peran): string
{
    return daftar_peran()[$peran]['label'] ?? $peran;
}

function menu_peran(string $peran): array
{
    return daftar_peran()[$peran]['menu'] ?? [];
}

/** Halaman pertama yang dibuka setelah login sesuai peran. */
function beranda_peran(string $peran): string
{
    $menu = menu_peran($peran);
    $pertama = reset($menu);

    return $pertama['url'] ?? 'login.php';
}

function pengguna_login(): ?array
{
    mulai_sesi();

    $pengguna = $_SESSION['pengguna'] ?? null;

    if (!is_array($pengguna) || !isset(daftar_peran()[$pengguna['peran'] ?? ''])) {
        return null;
    }

    return $pengguna;
}

/** cariAkun(username) pada :AkunPengguna. */
function cari_akun(mysqli $koneksi, string $username): ?array
{
    $statement = mysqli_prepare(
        $koneksi,
        'SELECT id_pengguna, username, nama_lengkap, password_hash, peran
         FROM pengguna WHERE username = ? LIMIT 1'
    );
    mysqli_stmt_bind_param($statement, 's', $username);
    mysqli_stmt_execute($statement);
    $akun = mysqli_fetch_assoc(mysqli_stmt_get_result($statement));
    mysqli_stmt_close($statement);

    return $akun ?: null;
}

/** Sisa masa kunci akun dalam menit (dibulatkan ke atas); 0 bila akun tidak terkunci. */
function sisa_menit_kunci(mysqli $koneksi, int $idPengguna): int
{
    $statement = mysqli_prepare(
        $koneksi,
        'SELECT TIMESTAMPDIFF(SECOND, NOW(), terkunci_sampai) AS sisa_detik FROM pengguna WHERE id_pengguna = ?'
    );
    mysqli_stmt_bind_param($statement, 'i', $idPengguna);
    mysqli_stmt_execute($statement);
    $baris = mysqli_fetch_assoc(mysqli_stmt_get_result($statement));
    mysqli_stmt_close($statement);

    return max(0, (int) ceil((int) ($baris['sisa_detik'] ?? 0) / 60));
}

/**
 * Menambah hitungan login gagal. Pada kegagalan kelima akun dikunci 15 menit dan hitungan kembali 0.
 * Mengembalikan sisa masa kunci dalam menit (0 bila akun belum terkunci).
 */
function catat_login_gagal(mysqli $koneksi, int $idPengguna): int
{
    $batas = BATAS_LOGIN_GAGAL;
    $menit = MENIT_KUNCI_LOGIN;

    // terkunci_sampai ditulis lebih dulu karena membaca nilai gagal_login sebelum diubah.
    $statement = mysqli_prepare(
        $koneksi,
        'UPDATE pengguna
         SET terkunci_sampai = IF(gagal_login + 1 >= ?, NOW() + INTERVAL ? MINUTE, NULL),
             gagal_login     = IF(gagal_login + 1 >= ?, 0, gagal_login + 1)
         WHERE id_pengguna = ?'
    );
    mysqli_stmt_bind_param($statement, 'iiii', $batas, $menit, $batas, $idPengguna);
    mysqli_stmt_execute($statement);
    mysqli_stmt_close($statement);

    return sisa_menit_kunci($koneksi, $idPengguna);
}

function reset_login_gagal(mysqli $koneksi, int $idPengguna): void
{
    $statement = mysqli_prepare(
        $koneksi,
        'UPDATE pengguna SET gagal_login = 0, terkunci_sampai = NULL WHERE id_pengguna = ?'
    );
    mysqli_stmt_bind_param($statement, 'i', $idPengguna);
    mysqli_stmt_execute($statement);
    mysqli_stmt_close($statement);
}

/**
 * Langkah 4-8 UC-05: validasi kredensial, cari akun, periksa kunci, lalu verifikasi password.
 * status: 'berhasil' (akun terisi), 'terkunci' (sisa_menit terisi), atau 'gagal' tanpa menyebut bagian yang salah.
 */
function proses_login(mysqli $koneksi, string $username, string $password): array
{
    $gagal = ['status' => 'gagal', 'akun' => null, 'sisa_menit' => 0];

    if ($username === '' || $password === '') {
        return $gagal;
    }

    $akun = cari_akun($koneksi, $username);
    if ($akun === null) {
        return $gagal;
    }

    $idPengguna = (int) $akun['id_pengguna'];

    $sisa = sisa_menit_kunci($koneksi, $idPengguna);
    if ($sisa > 0) {
        return ['status' => 'terkunci', 'akun' => null, 'sisa_menit' => $sisa];
    }

    if (!password_verify($password, $akun['password_hash'])) {
        $sisa = catat_login_gagal($koneksi, $idPengguna);
        if ($sisa > 0) {
            return ['status' => 'terkunci', 'akun' => null, 'sisa_menit' => $sisa];
        }

        return $gagal;
    }

    reset_login_gagal($koneksi, $idPengguna);

    return ['status' => 'berhasil', 'akun' => $akun, 'sisa_menit' => 0];
}

/** Langkah 9 UC-05: buatSesi(idPengguna, peran). */
function buat_sesi(array $akun): void
{
    mulai_sesi();
    session_regenerate_id(true);

    $_SESSION['pengguna'] = [
        'id_pengguna'  => (int) $akun['id_pengguna'],
        'username'     => $akun['username'],
        'nama_lengkap' => $akun['nama_lengkap'],
        'peran'        => $akun['peran'],
    ];
    unset($_SESSION['csrf_token']);
}

/** Logout: kosongkan data sesi dan ganti ID sesi sehingga sesi lama tidak bisa dipakai lagi. */
function hapus_sesi(): void
{
    mulai_sesi();

    $_SESSION = [];
    session_regenerate_id(true);
}

/**
 * Precondition setiap use case: pengguna sudah login dan perannya berhak.
 * Pengguna yang belum login diarahkan ke halaman login; peran yang tidak berhak diarahkan ke berandanya.
 */
function wajib_login(array $peranDiizinkan): array
{
    $pengguna = pengguna_login();

    if ($pengguna === null) {
        set_flash('info', 'Silakan login terlebih dahulu.');
        redirect('login.php');
    }

    if (!in_array($pengguna['peran'], $peranDiizinkan, true)) {
        set_flash('danger', 'Akses ditolak: peran ' . label_peran($pengguna['peran']) . ' tidak berhak membuka halaman tersebut.');
        redirect(beranda_peran($pengguna['peran']));
    }

    return $pengguna;
}
