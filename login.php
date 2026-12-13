<?php

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/fungsi.php';
require_once __DIR__ . '/includes/auth.php';

mulai_sesi();

$pengguna = pengguna_login();
if ($pengguna !== null) {
    redirect(beranda_peran($pengguna['peran']));
}

$username = '';
$errorLogin = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid($_POST['csrf_token'] ?? null)) {
        set_flash('danger', 'Sesi formulir sudah tidak berlaku. Silakan coba login lagi.');
        redirect('login.php');
    }

    $username = mb_substr(ambil_teks($_POST, 'username'), 0, 50);
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    $akun = verifikasi_login(db_koneksi(), $username, $password);

    if ($akun === null) {
        // Exc 4a UC-05: pesan umum tanpa menyebut bagian yang salah.
        $errorLogin = 'Login gagal. Username atau password tidak valid.';
    } else {
        buat_sesi($akun);
        set_flash('success', 'Selamat datang, ' . $akun['nama_lengkap'] . ' (' . label_peran($akun['peran']) . ').');
        redirect(beranda_peran($akun['peran']));
    }
}

$judulHalaman = 'Login';
$halamanAktif = 'login';
require __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-sm-10 col-md-7 col-lg-5">
        <div class="card shadow-sm kartu-login">
            <div class="card-body p-4">
                <h1 class="h4 mb-1">Masuk ke Sistem</h1>
                <p class="text-muted small mb-4">Sistem Informasi Inventori Gudang Suku Cadang Kendaraan</p>

                <?php if ($errorLogin !== null): ?>
                    <div class="alert alert-danger py-2" role="alert"><?= e($errorLogin) ?></div>
                <?php endif; ?>

                <form method="post" action="login.php" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" id="username" name="username" class="form-control" maxlength="50"
                               autocomplete="username" required autofocus value="<?= e($username) ?>">
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" id="password" name="password" class="form-control"
                               autocomplete="current-password" required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Login</button>
                </form>
            </div>
        </div>

        <div class="card mt-3 border-0 bg-transparent">
            <div class="card-body small text-muted px-1">
                <div class="fw-semibold mb-1">Akun demo</div>
                <dl class="row mb-0 akun-demo">
                    <dt class="col-5 fw-normal">Admin Gudang</dt>
                    <dd class="col-7 mb-1"><code>admin</code> / <code>admin123</code></dd>
                    <dt class="col-5 fw-normal">Bagian Penjualan</dt>
                    <dd class="col-7 mb-1"><code>penjualan</code> / <code>penjualan123</code></dd>
                    <dt class="col-5 fw-normal">Kepala Gudang</dt>
                    <dd class="col-7 mb-0"><code>kepala</code> / <code>kepala123</code></dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
