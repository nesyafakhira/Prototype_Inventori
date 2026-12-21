@extends('layouts.app')

@section('judul', 'Barang Masuk')

@section('content')
    <div class="page-head mb-4">
        <h1 class="h3 mb-1">Barang Masuk</h1>
        <p class="text-muted mb-0">Catat suku cadang dari pemasok setelah diperiksa Admin Gudang.</p>
    </div>

    <div class="card mb-4">
        <div class="card-header fw-semibold">Formulir Penerimaan Barang</div>
        <div class="card-body">
            <form method="post" action="{{ route('barang-masuk.store') }}">
                @csrf

                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="tanggal" class="form-label">Tanggal Penerimaan</label>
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
                        <label for="jumlah" class="form-label">Jumlah Diterima</label>
                        <input type="number" id="jumlah" name="jumlah" min="1" step="1" required
                               class="form-control @error('jumlah') is-invalid @enderror"
                               value="{{ old('jumlah') }}">
                        @error('jumlah')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="nama_pemasok" class="form-label">Nama Pemasok</label>
                        <input type="text" id="nama_pemasok" name="nama_pemasok" maxlength="100" required
                               class="form-control @error('nama_pemasok') is-invalid @enderror"
                               value="{{ old('nama_pemasok') }}">
                        @error('nama_pemasok')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="no_surat_jalan" class="form-label">No. Surat Jalan</label>
                        <input type="text" id="no_surat_jalan" name="no_surat_jalan" maxlength="50" required
                               class="form-control @error('no_surat_jalan') is-invalid @enderror"
                               value="{{ old('no_surat_jalan') }}">
                        @error('no_surat_jalan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <span class="form-label d-block">Hasil Pemeriksaan Fisik</span>
                        @foreach (\App\Enums\HasilPemeriksaan::cases() as $opsiPemeriksaan)
                            <div class="form-check form-check-inline">
                                <input class="form-check-input @error('hasil_pemeriksaan') is-invalid @enderror"
                                       type="radio" name="hasil_pemeriksaan"
                                       id="hasil_{{ $opsiPemeriksaan->value }}"
                                       value="{{ $opsiPemeriksaan->value }}"
                                       @checked(old('hasil_pemeriksaan') === $opsiPemeriksaan->value)>
                                <label class="form-check-label" for="hasil_{{ $opsiPemeriksaan->value }}">
                                    {{ $opsiPemeriksaan->label() }}
                                </label>
                            </div>
                        @endforeach
                        @error('hasil_pemeriksaan')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                        <div class="form-text">
                            Barang hanya dicatat dan stok hanya bertambah jika fisik barang sesuai dengan surat jalan.
                        </div>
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
                <thead class="table-light">
                    <tr>
                        <th>No. Transaksi</th>
                        <th>Tanggal</th>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th class="kolom-angka">Jumlah</th>
                        <th>Pemasok</th>
                        <th>No. Surat Jalan</th>
                        <th class="text-end">Bukti</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($riwayatMasuk as $transaksi)
                        <tr>
                            <td class="fw-semibold">{{ $transaksi->no_transaksi_masuk }}</td>
                            <td>{{ $transaksi->tanggal->format('d-m-Y') }}</td>
                            <td>{{ $transaksi->kode_barang }}</td>
                            <td>{{ $transaksi->barang->nama_barang }}</td>
                            <td class="kolom-angka">{{ $transaksi->jumlah }} {{ $transaksi->barang->satuan }}</td>
                            <td>{{ $transaksi->nama_pemasok }}</td>
                            <td>{{ $transaksi->no_surat_jalan }}</td>
                            <td class="text-end">
                                <a href="{{ route('barang-masuk.bukti', ['barangMasuk' => $transaksi->no_transaksi_masuk]) }}"
                                   class="btn btn-sm btn-outline-primary">Cetak</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Belum ada transaksi barang masuk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
