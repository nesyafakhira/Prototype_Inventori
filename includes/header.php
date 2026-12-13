<?php
require_once __DIR__ . '/fungsi.php';
require_once __DIR__ . '/auth.php';

$judulHalaman = $judulHalaman ?? 'Inventori Gudang';
$halamanAktif = $halamanAktif ?? '';
$flash = ambil_flash();
$penggunaAktif = pengguna_login();
$menuNavigasi = $penggunaAktif !== null ? menu_peran($penggunaAktif['peran']) : [];
$tautanBrand = $penggunaAktif !== null ? beranda_peran($penggunaAktif['peran']) : 'login.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judulHalaman) ?> - Inventori Gudang Suku Cadang</title>
    <link rel="stylesheet" href="assets/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary d-print-none">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="<?= e($tautanBrand) ?>">Inventori Gudang</a>
        <?php if ($penggunaAktif !== null): ?>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navUtama"
                    aria-controls="navUtama" aria-expanded="false" aria-label="Buka menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navUtama">
                <ul class="navbar-nav me-auto">
                    <?php foreach ($menuNavigasi as $kunci => $menu): ?>
                        <?php $aktif = $kunci === $halamanAktif; ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $aktif ? ' active' : '' ?>" href="<?= e($menu['url']) ?>"
                               <?= $aktif ? 'aria-current="page"' : '' ?>><?= e($menu['label']) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="d-flex align-items-center gap-3 text-white">
                    <span class="small lh-sm">
                        <span class="fw-semibold"><?= e($penggunaAktif['nama_lengkap']) ?></span><br>
                        <span class="opacity-75"><?= e(label_peran($penggunaAktif['peran'])) ?></span>
                    </span>
                    <form method="post" action="logout.php" class="m-0">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <button type="submit" class="btn btn-sm btn-outline-light">Logout</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</nav>
<main class="container py-4 flex-grow-1">
    <?php if ($flash !== null): ?>
        <div class="alert alert-<?= e($flash['tipe']) ?> alert-dismissible fade show d-print-none" role="alert">
            <?= e($flash['pesan']) ?>
            <?php if (!empty($flash['tautan'])): ?>
                <a href="<?= e($flash['tautan']['url']) ?>" class="alert-link ms-1"><?= e($flash['tautan']['label']) ?></a>
            <?php endif; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>
