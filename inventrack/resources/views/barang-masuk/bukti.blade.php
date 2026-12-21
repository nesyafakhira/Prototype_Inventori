@extends('layouts.print')

@section('judul', 'Bukti Penerimaan ' . $nomorBukti)

@section('content')
    <div class="dokumen-aksi d-print-none">
        <a href="{{ route('barang-masuk.index') }}" class="btn btn-outline-secondary">&larr; Kembali</a>
        <a href="{{ route('barang-masuk.cetak', $transaksi->no_transaksi_masuk) }}" class="btn btn-primary">Cetak Bukti</a>
    </div>

    <div class="card dokumen-cetak mx-auto">
        <div class="card-body p-4 p-md-5">
            <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4 gap-3">
                <div>
                    <img src="{{ asset('assets/images/inventrack-logo.svg') }}" alt="{{ config('app.name') }}" class="dokumen-logo">
                    <div class="text-muted small">Gudang Suku Cadang Kendaraan</div>
                </div>
                <div class="text-end">
                    <div class="fw-bold fs-5">BUKTI PENERIMAAN BARANG</div>
                    <div class="small">No. {{ $nomorBukti }}</div>
                </div>
            </div>

            <table class="table table-borderless table-sm mb-4 tabel-info">
                <tr><th>No. Transaksi Masuk</th><td>{{ $transaksi->no_transaksi_masuk }}</td></tr>
                <tr><th>Tanggal Penerimaan</th><td>{{ $transaksi->tanggal->format('d-m-Y') }}</td></tr>
                <tr><th>Nama Pemasok</th><td>{{ $transaksi->nama_pemasok }}</td></tr>
                <tr><th>No. Surat Jalan</th><td>{{ $transaksi->no_surat_jalan }}</td></tr>
                <tr><th>Hasil Pemeriksaan</th><td>Sesuai</td></tr>
            </table>

            <table class="table table-bordered align-middle mb-4">
                <thead>
                    <tr>
                        <th>Kode Barang</th>
                        <th>Nama Suku Cadang</th>
                        <th>Kategori</th>
                        <th>Kedaluwarsa</th>
                        <th class="kolom-angka">Jumlah Diterima</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>{{ $transaksi->kode_barang }}</td>
                        <td>{{ $transaksi->barang->nama_barang }}</td>
                        <td>{{ $transaksi->barang->kategori }}</td>
                        <td>{{ $transaksi->batchStok->tanggal_kedaluwarsa?->format('d-m-Y') ?? 'Tanpa kedaluwarsa' }}</td>
                        <td class="kolom-angka">{{ $transaksi->jumlah }} {{ $transaksi->barang->satuan }}</td>
                    </tr>
                </tbody>
            </table>

            <p class="small text-muted mb-5">
                Barang di atas telah diperiksa secara fisik, dinyatakan sesuai dengan surat jalan,
                dan telah dicatat ke dalam stok gudang.
            </p>

            <div class="row text-center">
                <div class="col-6">
                    <div>Diserahkan oleh,</div>
                    <div class="small text-muted">Pemasok</div>
                    <div class="garis-ttd"></div>
                    <div>{{ $transaksi->nama_pemasok }}</div>
                </div>
                <div class="col-6">
                    <div>Diterima oleh,</div>
                    <div class="small text-muted">Admin Gudang</div>
                    <div class="garis-ttd"></div>
                    <div>(.................................)</div>
                </div>
            </div>

            <div class="small text-muted mt-5">Dicetak {{ now()->format('d-m-Y H:i') }} oleh {{ auth()->user()->nama_lengkap }}</div>
        </div>
    </div>
@endsection
