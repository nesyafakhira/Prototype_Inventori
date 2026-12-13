<?php

/*
 * UC-05 Login dan pembatasan hak akses per peran.
 * Peran objek rancangan: :AuthController (fungsi di file ini) dan :AkunPengguna (tabel pengguna).
 */

require_once __DIR__ . '/fungsi.php';

const PERAN_ADMIN_GUDANG     = 'admin_gudang';
const PERAN_BAGIAN_PENJUALAN = 'bagian_penjualan';
const PERAN_KEPALA_GUDANG    = 'kepala_gudang';

/**
 * Hak akses sesuai Tabel 6.3 dan langkah 6 UC-05:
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
        'SELECT id_pengguna, username, nama_lengkap, password_hash, peran FROM pengguna WHERE username = ? LIMIT 1'
    );
    mysqli_stmt_bind_param($statement, 's', $username);
    mysqli_stmt_execute($statement);
    $akun = mysqli_fetch_assoc(mysqli_stmt_get_result($statement));
    mysqli_stmt_close($statement);

    return $akun ?: null;
}

/**
 * Langkah 4 UC-05: cari akun lalu verifikasiSandi().
 * Mengembalikan akun bila valid, null bila username atau password salah (tanpa membedakan keduanya).
 */
function verifikasi_login(mysqli $koneksi, string $username, string $password): ?array
{
    if ($username === '' || $password === '') {
        return null;
    }

    $akun = cari_akun($koneksi, $username);

    if ($akun === null || !password_verify($password, $akun['password_hash'])) {
        return null;
    }

    return $akun;
}

/** Langkah 5 UC-05: buatSesi(akun) dan tentukan peran. */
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
