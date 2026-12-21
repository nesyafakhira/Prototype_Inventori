@extends('layouts.app')

@section('judul', 'Barang Keluar')

@section('content')
    <div class="page-head mb-4">
        <h1 class="h3 mb-1">Barang Keluar</h1>
        <p class="text-muted mb-0">Ajukan permintaan suku cadang. Permintaan hanya disetujui jika stok gudang mencukupi.</p>
    </div>

    <div class="card mb-4">
        <div class="card-header fw-semibold">Formulir Permintaan Barang</div>
        <div class="card-body">
            <form method="post" action="{{ route('barang-keluar.store') }}">
                @csrf

                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="tanggal" class="form-label">Tanggal Pengeluaran</label>
                        <input type="date" id="tanggal" name="tanggal" required
                               class="form-control @error('tanggal') is-invalid @enderror"
                               value="{{ old('tanggal', now()->toDateString()) }}"
                               max="{{ now()->toDateString() }}">
                        @error('tanggal')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-8">
                        <label for="kode_barang" class="form-label">Barang</label>
                        <select id="kode_barang" name="kode_barang" required
                                class="form-select @error('kode_barang') is-invalid @enderror">
                            <option value="">-- Pilih barang --</option>
                            @foreach ($daftarBarang as $barang)
                                <option value="{{ $barang->kode_barang }}" @selected(old('kode_barang') === $barang->kode_barang)>
                                    {{ $barang->kode_barang }} - {{ $barang->nama_barang }} (stok: {{ $barang->jumlah_stok }} {{ $barang->satuan }})
                                </option>
                            @endforeach
                        </select>
                        @error('kode_barang')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="jumlah" class="form-label">Jumlah Diminta</label>
                        <input type="number" id="jumlah" name="jumlah" min="1" step="1" required
                               class="form-control @error('jumlah') is-invalid @enderror"
                               value="{{ old('jumlah') }}">
                        @error('jumlah')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-8">
                        <label for="nama_peminta" class="form-label">Nama Peminta (Bagian Penjualan)</label>
                        <input type="text" id="nama_peminta" readonly
                               class="form-control bg-light"
                               value="{{ $namaPeminta }}">
                        <div class="form-text">Terisi otomatis dari akun yang sedang login.</div>
                    </div>
                </div>

                <div class="form-text mt-3">
                    Permintaan hanya disetujui jika jumlah tidak melebihi stok terkini di gudang.
                </div>

                <div class="mt-3 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Proses Permintaan</button>
                    <a href="{{ route('barang-keluar.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header fw-semibold">Riwayat Barang Keluar</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>No. Transaksi</th>
                        <th>Tanggal</th>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th class="kolom-angka">Jumlah</th>
                        <th>Nama Peminta</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($riwayatKeluar as $transaksi)
                        <tr>
                            <td class="fw-semibold">{{ $transaksi->no_transaksi_keluar }}</td>
                            <td>{{ $transaksi->tanggal->format('d-m-Y') }}</td>
                            <td>{{ $transaksi->kode_barang }}</td>
                            <td>{{ $transaksi->barang->nama_barang }}</td>
                            <td class="kolom-angka">{{ $transaksi->jumlah }} {{ $transaksi->barang->satuan }}</td>
                            <td>{{ $transaksi->nama_peminta }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Belum ada transaksi barang keluar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
