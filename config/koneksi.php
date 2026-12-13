<?php

date_default_timezone_set('Asia/Jakarta');

function db_koneksi(): mysqli
{
    static $koneksi = null;

    if ($koneksi !== null) {
        return $koneksi;
    }

    $fileConfig = __DIR__ . '/config.php';
    if (!file_exists($fileConfig)) {
        halaman_error_koneksi('File config/config.php belum ada. Salin dari config/config.example.php lalu sesuaikan isinya.');
    }

    $config = require $fileConfig;

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        $koneksi = mysqli_connect(
            $config['db_host'],
            $config['db_user'],
            $config['db_pass'],
            $config['db_name'],
            (int) $config['db_port']
        );
        mysqli_set_charset($koneksi, 'utf8mb4');
    } catch (mysqli_sql_exception $e) {
        error_log('Koneksi database gagal: ' . $e->getMessage());
        halaman_error_koneksi('Koneksi ke database gagal. Pastikan MySQL di XAMPP sudah berjalan dan isi config/config.php sudah benar.');
    }

    return $koneksi;
}

/** Exc 2a UC-03: tampilkan pesan koneksi gagal tanpa menampilkan data. */
function halaman_error_koneksi(string $pesan): never
{
    http_response_code(500);
    $pesanAman = htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8');
    exit(<<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Koneksi Gagal - Inventori Gudang Suku Cadang</title>
    <link rel="stylesheet" href="assets/vendor/bootstrap/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container py-5" style="max-width: 640px">
    <div class="alert alert-danger shadow-sm" role="alert">
        <h1 class="h5 alert-heading">Sistem tidak dapat terhubung ke database</h1>
        <p class="mb-0">{$pesanAman}</p>
    </div>
</div>
</body>
</html>
HTML);
}
