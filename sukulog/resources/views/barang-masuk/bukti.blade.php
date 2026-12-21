@extends('layouts.print')

@section('judul', 'Bukti Penerimaan ' . $nomorBukti)

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3 d-print-none">
        <a href="{{ route('barang-masuk.index') }}" class="btn btn-outline-secondary">&larr; Kembali</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">Cetak Bukti</button>
    </div>

    <div class="card dokumen-cetak mx-auto">
        <div class="card-body p-4 p-md-5">
            <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
                <div>
                    <div class="fw-bold fs-5">{{ config('app.name') }}</div>
                    <div class="text-muted small">Sistem Informasi Inventori Gudang Suku Cadang Kendaraan</div>
                </div>
                <div class="text-end">
                    <div class="fw-bold fs-5">BUKTI PENERIMAAN BARANG</div>
                    <div class="small">No. {{ $nomorBukti }}</div>
                </div>
            </div>

            <table class="table table-borderless table-sm mb-4 tabel-info">
                <tr>
                    <th>No. Transaksi Masuk</th>
                    <td>{{ $barangMasuk->no_transaksi_masuk }}</td>
                </tr>
                <tr>
                    <th>Tanggal Penerimaan</th>
                    <td>{{ $barangMasuk->tanggal->format('d-m-Y') }}</td>
                </tr>
                <tr>
                    <th>Nama Pemasok</th>
                    <td>{{ $barangMasuk->nama_pemasok }}</td>
                </tr>
                <tr>
                    <th>No. Surat Jalan</th>
                    <td>{{ $barangMasuk->no_surat_jalan }}</td>
                </tr>
                <tr>
                    <th>Hasil Pemeriksaan</th>
                    <td>Sesuai</td>
                </tr>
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
                        <td>{{ $barangMasuk->kode_barang }}</td>
                        <td>{{ $barangMasuk->barang->nama_barang }}</td>
                        <td>{{ $barangMasuk->barang->kategori }}</td>
                        <td class="kolom-angka">{{ $barangMasuk->jumlah }} {{ $barangMasuk->barang->satuan }}</td>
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
                    <div>{{ $barangMasuk->nama_pemasok }}</div>
                </div>
                <div class="col-6">
                    <div>Diterima oleh,</div>
                    <div class="small text-muted">Admin Gudang</div>
                    <div class="garis-ttd"></div>
                    <div>(.................................)</div>
                </div>
            </div>

            <div class="small text-muted mt-5">
                Dicetak {{ now()->format('d-m-Y H:i') }} oleh {{ $pengguna?->nama_lengkap ?? '-' }}
            </div>
        </div>
    </div>
@endsection
