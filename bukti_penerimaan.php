<?php

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/fungsi.php';
require_once __DIR__ . '/includes/barang_masuk.php';
require_once __DIR__ . '/includes/auth.php';

$pengguna = wajib_login([PERAN_ADMIN_GUDANG]);
$koneksi = db_koneksi();

$noTransaksi = filter_var($_GET['no'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$transaksi = $noTransaksi !== false ? ambil_barang_masuk($koneksi, $noTransaksi) : null;

if ($transaksi === null) {
    set_flash('danger', 'Transaksi barang masuk tidak ditemukan.');
    redirect('barang_masuk.php');
}

$nomorBukti = sprintf('BPB-%s-%05d', date('Ymd', strtotime($transaksi['tanggal'])), $transaksi['no_transaksi_masuk']);

$judulHalaman = 'Bukti Penerimaan ' . $nomorBukti;
$halamanAktif = 'barang_masuk';
require __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 d-print-none">
    <a href="barang_masuk.php" class="btn btn-outline-secondary">&larr; Kembali</a>
    <button type="button" class="btn btn-primary" onclick="window.print()">Cetak Bukti</button>
</div>

<div class="card dokumen-cetak mx-auto">
    <div class="card-body p-4 p-md-5">
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
            <div>
                <div class="fw-bold fs-5">Gudang Suku Cadang Kendaraan</div>
                <div class="text-muted small">Sistem Informasi Inventori Gudang</div>
            </div>
            <div class="text-end">
                <div class="fw-bold fs-5">BUKTI PENERIMAAN BARANG</div>
                <div class="small">No. <?= e($nomorBukti) ?></div>
            </div>
        </div>

        <table class="table table-borderless table-sm mb-4 tabel-info">
            <tr><th>No. Transaksi Masuk</th><td><?= e($transaksi['no_transaksi_masuk']) ?></td></tr>
            <tr><th>Tanggal Penerimaan</th><td><?= e(format_tanggal($transaksi['tanggal'])) ?></td></tr>
            <tr><th>Nama Pemasok</th><td><?= e($transaksi['nama_pemasok']) ?></td></tr>
            <tr><th>No. Surat Jalan</th><td><?= e($transaksi['no_surat_jalan']) ?></td></tr>
            <tr><th>Hasil Pemeriksaan</th><td>Sesuai</td></tr>
        </table>

        <table class="table table-bordered align-middle mb-4">
            <thead class="table-light">
                <tr>
                    <th>Kode Barang</th>
                    <th>Nama Suku Cadang</th>
                    <th>Kategori</th>
                    <th class="kolom-angka">Jumlah Diterima</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?= e($transaksi['kode_barang']) ?></td>
                    <td><?= e($transaksi['nama_barang']) ?></td>
                    <td><?= e($transaksi['kategori']) ?></td>
                    <td class="kolom-angka"><?= e($transaksi['jumlah'] . ' ' . $transaksi['satuan']) ?></td>
                </tr>
            </tbody>
        </table>

        <p class="small text-muted mb-5">
            Barang di atas telah diperiksa secara fisik, dinyatakan sesuai dengan surat jalan,
            dan telah dicatat ke dalam stok gudang.
        </p>

        <div class="row text-center tanda-tangan">
            <div class="col-6">
                <div>Diserahkan oleh,</div>
                <div class="small text-muted">Pemasok</div>
                <div class="garis-ttd"></div>
                <div><?= e($transaksi['nama_pemasok']) ?></div>
            </div>
            <div class="col-6">
                <div>Diterima oleh,</div>
                <div class="small text-muted">Admin Gudang</div>
                <div class="garis-ttd"></div>
                <div>(.................................)</div>
            </div>
        </div>

        <div class="small text-muted mt-5">Dicetak <?= e(date('d-m-Y H:i')) ?> oleh <?= e($pengguna['nama_lengkap']) ?></div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
