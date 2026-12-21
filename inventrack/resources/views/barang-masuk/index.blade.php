@extends('layouts.app')

@section('judul', 'Barang Masuk')

@section('content')
    <div class="page-head mb-4">
        <h1 class="h3 mb-1">Barang Masuk</h1>
        <p class="mb-0">Catat suku cadang dari pemasok setelah fisiknya diperiksa. Setiap penerimaan menjadi satu batch stok.</p>
    </div>

    <div class="card mb-4">
        <div class="card-header fw-semibold">Formulir Penerimaan Barang</div>
        <div class="card-body">
            <form method="post" action="{{ route('barang-masuk.simpan') }}">
                @csrf

                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="tanggal" class="form-label">Tanggal Penerimaan</label>
                        <input type="date" id="tanggal" name="tanggal" required max="{{ today()->toDateString() }}"
                               class="form-control @error('tanggal') is-invalid @enderror"
                               value="{{ old('tanggal', today()->toDateString()) }}">
                        @error('tanggal') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-8">
                        <label for="kode_barang" class="form-label">Barang</label>
                        <select id="kode_barang" name="kode_barang" required
                                class="form-select @error('kode_barang') is-invalid @enderror">
                            <option value="">-- Pilih barang --</option>
                            @foreach ($daftarBarang as $barang)
                                <option value="{{ $barang->kode_barang }}"
                                        data-kedaluwarsa="{{ (int) $barang->punya_kedaluwarsa }}"
                                        @selected(old('kode_barang') === $barang->kode_barang)>
                                    {{ $barang->kode_barang }} - {{ $barang->nama_barang }} (stok: {{ $barang->stok_layak }} {{ $barang->satuan }})
                                </option>
                            @endforeach
                        </select>
                        @error('kode_barang') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="jumlah" class="form-label">Jumlah Diterima</label>
                        <input type="number" id="jumlah" name="jumlah" min="1" step="1" required
                               class="form-control @error('jumlah') is-invalid @enderror" value="{{ old('jumlah') }}">
                        @error('jumlah') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-8" id="isian-kedaluwarsa">
                        <label for="tanggal_kedaluwarsa" class="form-label">Tanggal Kedaluwarsa</label>
                        <input type="date" id="tanggal_kedaluwarsa" name="tanggal_kedaluwarsa"
                               min="{{ today()->addDay()->toDateString() }}"
                               class="form-control @error('tanggal_kedaluwarsa') is-invalid @enderror"
                               value="{{ old('tanggal_kedaluwarsa') }}">
                        @error('tanggal_kedaluwarsa') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text" id="info-kedaluwarsa">Diisi hanya untuk barang yang memiliki masa kedaluwarsa.</div>
                    </div>

                    <div class="col-md-6">
                        <label for="nama_pemasok" class="form-label">Nama Pemasok</label>
                        <input type="text" id="nama_pemasok" name="nama_pemasok" maxlength="100" required
                               class="form-control @error('nama_pemasok') is-invalid @enderror" value="{{ old('nama_pemasok') }}">
                        @error('nama_pemasok') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="no_surat_jalan" class="form-label">No. Surat Jalan</label>
                        <input type="text" id="no_surat_jalan" name="no_surat_jalan" maxlength="50" required
                               class="form-control @error('no_surat_jalan') is-invalid @enderror" value="{{ old('no_surat_jalan') }}">
                        @error('no_surat_jalan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12">
                        <span class="form-label d-block">Hasil Pemeriksaan Fisik</span>
                        @foreach (['sesuai' => 'Sesuai', 'tidak_sesuai' => 'Tidak Sesuai'] as $nilai => $label)
                            <div class="form-check form-check-inline">
                                <input class="form-check-input @error('hasil_pemeriksaan') is-invalid @enderror" type="radio"
                                       name="hasil_pemeriksaan" id="hasil_{{ $nilai }}" value="{{ $nilai }}" required
                                       @checked(old('hasil_pemeriksaan') === $nilai)>
                                <label class="form-check-label" for="hasil_{{ $nilai }}">{{ $label }}</label>
                            </div>
                        @endforeach
                        @error('hasil_pemeriksaan') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        <div class="form-text">Barang hanya dicatat dan stok hanya bertambah jika fisik barang sesuai dengan surat jalan.</div>
                    </div>
                </div>

                <div class="mt-4 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Simpan Barang Masuk</button>
                    <a href="{{ route('barang-masuk.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header fw-semibold">Riwayat Barang Masuk</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>No. Transaksi</th>
                        <th>Tanggal</th>
                        <th>Barang</th>
                        <th class="kolom-angka">Jumlah</th>
                        <th>Kedaluwarsa</th>
                        <th>Pemasok</th>
                        <th>No. Surat Jalan</th>
                        <th class="text-end">Bukti</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($riwayat as $transaksi)
                        <tr>
                            <td class="fw-semibold">{{ $transaksi->no_transaksi_masuk }}</td>
                            <td class="text-nowrap">{{ $transaksi->tanggal->format('d-m-Y') }}</td>
                            <td><span class="fw-semibold text-nowrap">{{ $transaksi->kode_barang }}</span><br>{{ $transaksi->barang->nama_barang }}</td>
                            <td class="kolom-angka">{{ $transaksi->jumlah }} {{ $transaksi->barang->satuan }}</td>
                            <td><x-kedaluwarsa :batch="$transaksi->batchStok" /></td>
                            <td class="text-break">{{ $transaksi->nama_pemasok }}</td>
                            <td class="text-break">{{ $transaksi->no_surat_jalan }}</td>
                            <td class="text-end">
                                <a href="{{ route('barang-masuk.bukti', $transaksi->no_transaksi_masuk) }}" class="btn btn-sm btn-outline-primary">Cetak</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada transaksi barang masuk.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($riwayat->hasPages())
            <div class="card-footer">{{ $riwayat->links() }}</div>
        @endif
    </div>
@endsection

@push('skrip')
    <script src="{{ asset('assets/js/barang-masuk.js') }}"></script>
@endpush
