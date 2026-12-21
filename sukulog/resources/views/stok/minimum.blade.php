@extends('layouts.app')

@section('judul', 'Stok Minimum')

@section('content')
    <div class="page-head mb-4">
        <h1 class="h3 mb-1">Stok Minimum</h1>
        <p class="text-muted mb-0">Daftar barang yang perlu restok atau habis beserta kekurangan stoknya.</p>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6">
            <div class="card kartu-ringkasan h-100">
                <div class="card-body">
                    <div class="text-muted small">Perlu restok</div>
                    <div class="angka text-warning-emphasis">{{ $ringkasan['perlu_restok'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6">
            <div class="card kartu-ringkasan h-100">
                <div class="card-body">
                    <div class="text-muted small">Stok habis</div>
                    <div class="angka text-danger">{{ $ringkasan['stok_habis'] }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Kode</th>
                        <th>Nama Suku Cadang</th>
                        <th>Kategori</th>
                        <th>Satuan</th>
                        <th class="kolom-angka">Stok</th>
                        <th class="kolom-angka">Stok Min.</th>
                        <th class="kolom-angka">Kekurangan</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftarBarang as $barang)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td class="fw-semibold">{{ $barang->kode_barang }}</td>
                            <td>{{ $barang->nama_barang }}</td>
                            <td>{{ $barang->kategori }}</td>
                            <td>{{ $barang->satuan }}</td>
                            <td class="kolom-angka">{{ $barang->jumlah_stok }}</td>
                            <td class="kolom-angka">{{ $barang->stok_minimum }}</td>
                            <td class="kolom-angka">{{ $barang->kekuranganStok() }} {{ $barang->satuan }}</td>
                            <td><x-status-badge :status="$barang->statusStok()" /></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">Semua barang berada di atas stok minimum.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer small text-muted">
            Menampilkan {{ $daftarBarang->count() }} barang yang perlu perhatian.
        </div>
    </div>
@endsection
