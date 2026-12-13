<?php

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/fungsi.php';
require_once __DIR__ . '/includes/laporan.php';
require_once __DIR__ . '/includes/auth.php';

$pengguna = wajib_login([PERAN_KEPALA_GUDANG]);
$koneksi = db_koneksi();

$periode = periode_awal_laporan();
$error = [];
$laporan = null;

// Langkah 3 UC-04: Kepala Gudang mengisi periode lalu meminta laporan.
if (isset($_GET['tanggal_awal']) || isset($_GET['tanggal_akhir'])) {
    $periode = [
        'tanggal_awal'  => ambil_teks($_GET, 'tanggal_awal'),
        'tanggal_akhir' => ambil_teks($_GET, 'tanggal_akhir'),
    ];
    $error = validasi_periode($periode);

    if ($error === []) {
        $laporan = susun_laporan($koneksi, $periode['tanggal_awal'], $periode['tanggal_akhir']);
    }
}

$judulHalaman = 'Laporan Stok dan Mutasi';
$halamanAktif = 'laporan';
require __DIR__ . '/includes/header.php';
?>

<div class="mb-4 d-print-none">
    <h1 class="h3 mb-1">Laporan Stok dan Mutasi</h1>
    <p class="text-muted mb-0">Rekap stok terkini, mutasi barang masuk dan keluar per periode, serta peringatan restok.</p>
</div>

<div class="card mb-4 d-print-none">
    <div class="card-header fw-semibold">Periode Laporan</div>
    <div class="card-body">
        <?php if ($error !== []): ?>
            <div class="alert alert-danger py-2" role="alert">Periode tidak valid. Periksa kembali isian yang ditandai merah.</div>
        <?php endif; ?>
        <form method="get" action="laporan.php" class="row g-3 align-items-start" novalidate>
            <div class="col-md-4">
                <label for="tanggal_awal" class="form-label">Tanggal Awal</label>
                <input type="date" id="tanggal_awal" name="tanggal_awal" required
                       class="form-control<?= kelas_error($error, 'tanggal_awal') ?>"
                       value="<?= e($periode['tanggal_awal']) ?>">
                <?= pesan_error($error, 'tanggal_awal') ?>
            </div>
            <div class="col-md-4">
                <label for="tanggal_akhir" class="form-label">Tanggal Akhir</label>
                <input type="date" id="tanggal_akhir" name="tanggal_akhir" required
                       class="form-control<?= kelas_error($error, 'tanggal_akhir') ?>"
                       value="<?= e($periode['tanggal_akhir']) ?>">
                <?= pesan_error($error, 'tanggal_akhir') ?>
            </div>
            <div class="col-md-4 d-flex gap-2 tombol-periode">
                <button type="submit" class="btn btn-primary flex-grow-1">Tampilkan Laporan</button>
                <?php if ($laporan !== null): ?>
                    <button type="button" class="btn btn-outline-primary" onclick="window.print()">Cetak</button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php if ($laporan === null && $error === []): ?>
    <div class="text-center text-muted py-5 d-print-none">
        Pilih periode, lalu klik <strong>Tampilkan Laporan</strong>.
    </div>
<?php endif; ?>

<?php if ($laporan !== null): ?>
    <?php
    $adaMutasi = $laporan['detail_masuk'] !== [] || $laporan['detail_keluar'] !== [];
    $jumlahPeringatan = count($laporan['peringatan']);
    ?>
    <div class="dokumen-laporan">
        <div class="d-flex flex-wrap justify-content-between align-items-end border-bottom pb-2 mb-3 gap-2">
            <div>
                <div class="fw-bold fs-5">Laporan Stok dan Mutasi Barang</div>
                <div class="text-muted small">Gudang Suku Cadang Kendaraan</div>
            </div>
            <div class="text-md-end small">
                Periode: <strong><?= e(format_tanggal($laporan['periode']['awal'])) ?></strong>
                s.d. <strong><?= e(format_tanggal($laporan['periode']['akhir'])) ?></strong><br>
                Dibuat: <?= e($laporan['dibuat']) ?> oleh <?= e($pengguna['nama_lengkap']) ?>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="card kartu-ringkasan h-100"><div class="card-body">
                    <div class="text-muted small">Jenis barang</div>
                    <div class="angka"><?= count($laporan['baris']) ?></div>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card kartu-ringkasan h-100"><div class="card-body">
                    <div class="text-muted small">Total masuk (periode)</div>
                    <div class="angka text-success"><?= e($laporan['total']['masuk']) ?></div>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card kartu-ringkasan h-100"><div class="card-body">
                    <div class="text-muted small">Total keluar (periode)</div>
                    <div class="angka text-primary"><?= e($laporan['total']['keluar']) ?></div>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card kartu-ringkasan h-100"><div class="card-body">
                    <div class="text-muted small">Perlu restok</div>
                    <div class="angka text-warning-emphasis"><?= $jumlahPeringatan ?></div>
                </div></div>
            </div>
        </div>

        <?php if (!$adaMutasi): ?>
            <div class="alert alert-info" role="status">
                Tidak ada transaksi barang masuk maupun keluar pada periode ini. Mutasi bernilai nol.
            </div>
        <?php endif; ?>

        <h2 class="h6 fw-semibold mt-4">A. Stok dan Mutasi per Barang</h2>
        <div class="card mb-4">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Kode</th>
                            <th>Nama Suku Cadang</th>
                            <th>Satuan</th>
                            <th class="kolom-angka">Masuk</th>
                            <th class="kolom-angka">Keluar</th>
                            <th class="kolom-angka">Stok Terkini</th>
                            <th class="kolom-angka">Stok Min.</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($laporan['baris'] as $nomor => $barang): ?>
                            <tr>
                                <td><?= $nomor + 1 ?></td>
                                <td class="fw-semibold"><?= e($barang['kode_barang']) ?></td>
                                <td><?= e($barang['nama_barang']) ?></td>
                                <td><?= e($barang['satuan']) ?></td>
                                <td class="kolom-angka"><?= e($barang['masuk']) ?></td>
                                <td class="kolom-angka"><?= e($barang['keluar']) ?></td>
                                <td class="kolom-angka"><?= e($barang['jumlah_stok']) ?></td>
                                <td class="kolom-angka"><?= e($barang['stok_minimum']) ?></td>
                                <td><span class="badge <?= e($barang['status']['kelas']) ?>"><?= e($barang['status']['label']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-light fw-semibold">
                        <tr>
                            <td colspan="4">Total</td>
                            <td class="kolom-angka"><?= e($laporan['total']['masuk']) ?></td>
                            <td class="kolom-angka"><?= e($laporan['total']['keluar']) ?></td>
                            <td class="kolom-angka"><?= e($laporan['total']['stok']) ?></td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <p class="small text-muted">Stok terkini adalah stok saat laporan dibuat, bukan stok historis pada akhir periode.</p>

        <h2 class="h6 fw-semibold mt-4">B. Peringatan Restok</h2>
        <?php if ($jumlahPeringatan === 0): ?>
            <div class="alert alert-success" role="status">Tidak ada barang yang mencapai batas stok minimum.</div>
        <?php else: ?>
            <div class="card mb-4 border-warning">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-warning">
                            <tr>
                                <th>Kode</th>
                                <th>Nama Suku Cadang</th>
                                <th class="kolom-angka">Stok Terkini</th>
                                <th class="kolom-angka">Stok Min.</th>
                                <th class="kolom-angka">Selisih ke Min.</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($laporan['peringatan'] as $barang): ?>
                                <tr>
                                    <td class="fw-semibold"><?= e($barang['kode_barang']) ?></td>
                                    <td><?= e($barang['nama_barang']) ?></td>
                                    <td class="kolom-angka"><?= e($barang['jumlah_stok'] . ' ' . $barang['satuan']) ?></td>
                                    <td class="kolom-angka"><?= e($barang['stok_minimum']) ?></td>
                                    <td class="kolom-angka"><?= e($barang['kekurangan']) ?></td>
                                    <td><span class="badge <?= e($barang['status']['kelas']) ?>"><?= e($barang['status']['label']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <h2 class="h6 fw-semibold mt-4">C. Rincian Barang Masuk</h2>
        <div class="card mb-4">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No. Trans.</th>
                            <th>Tanggal</th>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th class="kolom-angka">Jumlah</th>
                            <th>Pemasok</th>
                            <th>No. Surat Jalan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($laporan['detail_masuk'] === []): ?>
                            <tr><td colspan="7" class="text-center text-muted py-3">Tidak ada transaksi barang masuk pada periode ini.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($laporan['detail_masuk'] as $transaksi): ?>
                            <tr>
                                <td><?= e($transaksi['no_transaksi_masuk']) ?></td>
                                <td><?= e(format_tanggal($transaksi['tanggal'])) ?></td>
                                <td><?= e($transaksi['kode_barang']) ?></td>
                                <td><?= e($transaksi['nama_barang']) ?></td>
                                <td class="kolom-angka"><?= e($transaksi['jumlah'] . ' ' . $transaksi['satuan']) ?></td>
                                <td><?= e($transaksi['nama_pemasok']) ?></td>
                                <td><?= e($transaksi['no_surat_jalan']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <h2 class="h6 fw-semibold mt-4">D. Rincian Barang Keluar</h2>
        <div class="card mb-4">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No. Trans.</th>
                            <th>Tanggal</th>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th class="kolom-angka">Jumlah</th>
                            <th>Nama Peminta</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($laporan['detail_keluar'] === []): ?>
                            <tr><td colspan="6" class="text-center text-muted py-3">Tidak ada transaksi barang keluar pada periode ini.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($laporan['detail_keluar'] as $transaksi): ?>
                            <tr>
                                <td><?= e($transaksi['no_transaksi_keluar']) ?></td>
                                <td><?= e(format_tanggal($transaksi['tanggal'])) ?></td>
                                <td><?= e($transaksi['kode_barang']) ?></td>
                                <td><?= e($transaksi['nama_barang']) ?></td>
                                <td class="kolom-angka"><?= e($transaksi['jumlah'] . ' ' . $transaksi['satuan']) ?></td>
                                <td><?= e($transaksi['nama_peminta']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
