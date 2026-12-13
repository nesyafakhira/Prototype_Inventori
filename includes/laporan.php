<?php

/*
 * UC-04 Buat Laporan Stok dan Mutasi (Proses 3.0, P-Spec 3.3.3).
 * Peran objek rancangan: :LaporanController. Membaca D1, D2, D3 tanpa mengubah data.
 */

require_once __DIR__ . '/fungsi.php';
require_once __DIR__ . '/barang.php';

function periode_awal_laporan(): array
{
    return [
        'tanggal_awal'  => date('Y-m-01'),
        'tanggal_akhir' => date('Y-m-d'),
    ];
}

function format_tanggal_valid(string $tanggal): bool
{
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tanggal, $bagian) === 1
        && checkdate((int) $bagian[2], (int) $bagian[3], (int) $bagian[1]);
}

/** Langkah 4 UC-04: format tanggal benar dan tanggal awal <= tanggal akhir. */
function validasi_periode(array $periode): array
{
    $error = [];

    foreach (['tanggal_awal' => 'Tanggal awal', 'tanggal_akhir' => 'Tanggal akhir'] as $kolom => $label) {
        if ($periode[$kolom] === '') {
            $error[$kolom] = $label . ' wajib diisi.';
        } elseif (!format_tanggal_valid($periode[$kolom])) {
            $error[$kolom] = 'Format ' . strtolower($label) . ' tidak valid.';
        }
    }

    if ($error === [] && $periode['tanggal_awal'] > $periode['tanggal_akhir']) {
        $error['tanggal_akhir'] = 'Periode tidak valid: tanggal akhir harus sama dengan atau setelah tanggal awal.';
    }

    return $error;
}

/** rekapMasuk(periode) / rekapKeluar(periode): total jumlah per barang pada periode. */
function rekap_mutasi(mysqli $koneksi, string $tabel, string $awal, string $akhir): array
{
    $tabelValid = ['barang_masuk', 'barang_keluar'];
    if (!in_array($tabel, $tabelValid, true)) {
        throw new InvalidArgumentException('Tabel mutasi tidak dikenal.');
    }

    $statement = mysqli_prepare(
        $koneksi,
        "SELECT kode_barang, SUM(jumlah) AS total, COUNT(*) AS jumlah_transaksi
         FROM {$tabel}
         WHERE tanggal BETWEEN ? AND ?
         GROUP BY kode_barang"
    );
    mysqli_stmt_bind_param($statement, 'ss', $awal, $akhir);
    mysqli_stmt_execute($statement);
    $hasil = mysqli_stmt_get_result($statement);

    $rekap = [];
    while ($baris = mysqli_fetch_assoc($hasil)) {
        $rekap[$baris['kode_barang']] = (int) $baris['total'];
    }
    mysqli_stmt_close($statement);

    return $rekap;
}

function detail_barang_masuk_periode(mysqli $koneksi, string $awal, string $akhir): array
{
    $statement = mysqli_prepare(
        $koneksi,
        'SELECT bm.no_transaksi_masuk, bm.tanggal, bm.kode_barang, db.nama_barang, db.satuan,
                bm.jumlah, bm.nama_pemasok, bm.no_surat_jalan
         FROM barang_masuk AS bm
         JOIN data_barang AS db ON db.kode_barang = bm.kode_barang
         WHERE bm.tanggal BETWEEN ? AND ?
         ORDER BY bm.tanggal, bm.no_transaksi_masuk'
    );
    mysqli_stmt_bind_param($statement, 'ss', $awal, $akhir);
    mysqli_stmt_execute($statement);
    $daftar = mysqli_fetch_all(mysqli_stmt_get_result($statement), MYSQLI_ASSOC);
    mysqli_stmt_close($statement);

    return $daftar;
}

function detail_barang_keluar_periode(mysqli $koneksi, string $awal, string $akhir): array
{
    $statement = mysqli_prepare(
        $koneksi,
        'SELECT bk.no_transaksi_keluar, bk.tanggal, bk.kode_barang, db.nama_barang, db.satuan,
                bk.jumlah, bk.nama_peminta
         FROM barang_keluar AS bk
         JOIN data_barang AS db ON db.kode_barang = bk.kode_barang
         WHERE bk.tanggal BETWEEN ? AND ?
         ORDER BY bk.tanggal, bk.no_transaksi_keluar'
    );
    mysqli_stmt_bind_param($statement, 'ss', $awal, $akhir);
    mysqli_stmt_execute($statement);
    $daftar = mysqli_fetch_all(mysqli_stmt_get_result($statement), MYSQLI_ASSOC);
    mysqli_stmt_close($statement);

    return $daftar;
}

/**
 * Langkah 5-8 UC-04: baca D1, rekap D2 dan D3 sesuai periode,
 * jalankan Periksa Stok Minimum (UC-06) untuk setiap barang, lalu susun laporan.
 */
function susun_laporan(mysqli $koneksi, string $awal, string $akhir): array
{
    $daftarBarang = ambil_daftar_barang($koneksi);
    $rekapMasuk = rekap_mutasi($koneksi, 'barang_masuk', $awal, $akhir);
    $rekapKeluar = rekap_mutasi($koneksi, 'barang_keluar', $awal, $akhir);

    $baris = [];
    $peringatan = [];
    $total = ['masuk' => 0, 'keluar' => 0, 'stok' => 0];

    foreach ($daftarBarang as $barang) {
        $kode = $barang['kode_barang'];
        $stok = (int) $barang['jumlah_stok'];
        $minimum = (int) $barang['stok_minimum'];
        $masuk = $rekapMasuk[$kode] ?? 0;
        $keluar = $rekapKeluar[$kode] ?? 0;
        $status = info_status_stok($stok, $minimum);

        $item = $barang + [
            'masuk'  => $masuk,
            'keluar' => $keluar,
            'status' => $status,
        ];
        $baris[] = $item;

        if (perlu_restok($stok, $minimum)) {
            $item['kekurangan'] = $minimum - $stok;
            $peringatan[] = $item;
        }

        $total['masuk'] += $masuk;
        $total['keluar'] += $keluar;
        $total['stok'] += $stok;
    }

    return [
        'periode'       => ['awal' => $awal, 'akhir' => $akhir],
        'dibuat'        => date('d-m-Y H:i'),
        'baris'         => $baris,
        'peringatan'    => $peringatan,
        'total'         => $total,
        'detail_masuk'  => detail_barang_masuk_periode($koneksi, $awal, $akhir),
        'detail_keluar' => detail_barang_keluar_periode($koneksi, $awal, $akhir),
    ];
}
