@extends($cetak ? 'layouts.print' : 'layouts.app')

@section('judul', 'Laporan Stok dan Mutasi')

@section('content')
    @if ($cetak)
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 d-print-none">
            <a href="{{ route('laporan.index', [
                'tanggal_awal' => $laporan['periode']['tanggal_awal'],
                'tanggal_akhir' => $laporan['periode']['tanggal_akhir'],
            ]) }}" class="btn btn-outline-secondary">&larr; Kembali</a>
            <button type="button" class="btn btn-primary" onclick="window.print()">Cetak Laporan</button>
        </div>
    @else
        <div class="page-head mb-4">
            <h1 class="h3 mb-1">Laporan Stok dan Mutasi</h1>
            <p class="text-muted mb-0">
                Rekap stok terkini, mutasi barang masuk dan keluar per periode, serta peringatan restok.
            </p>
        </div>

        <div class="card mb-4 d-print-none">
            <div class="card-header fw-semibold">Periode Laporan</div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger py-2" role="alert">
                        Periode tidak valid. Periksa kembali isian yang ditandai merah.
                    </div>
                @endif
                <form method="get" action="{{ route('laporan.index') }}" class="row g-3 align-items-start" novalidate>
                    <div class="col-md-4">
                        <label for="tanggal_awal" class="form-label">Tanggal Awal</label>
                        <input type="date" id="tanggal_awal" name="tanggal_awal" required
                               class="form-control @error('tanggal_awal') is-invalid @enderror"
                               value="{{ old('tanggal_awal', $laporan['periode']['tanggal_awal']) }}">
                        @error('tanggal_awal')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4">
                        <label for="tanggal_akhir" class="form-label">Tanggal Akhir</label>
                        <input type="date" id="tanggal_akhir" name="tanggal_akhir" required
                               class="form-control @error('tanggal_akhir') is-invalid @enderror"
                               value="{{ old('tanggal_akhir', $laporan['periode']['tanggal_akhir']) }}">
                        @error('tanggal_akhir')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4 d-flex flex-wrap gap-2 tombol-periode">
                        <button type="submit" class="btn btn-primary flex-grow-1">Tampilkan Laporan</button>
                        <a href="{{ route('laporan.index', [
                            'tanggal_awal' => $laporan['periode']['tanggal_awal'],
                            'tanggal_akhir' => $laporan['periode']['tanggal_akhir'],
                            'cetak' => 1,
                        ]) }}" target="_blank" rel="noopener" class="btn btn-outline-primary">Cetak</a>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @php
        $adaMutasi = $laporan['detail_masuk']->isNotEmpty() || $laporan['detail_keluar']->isNotEmpty();
        $jumlahPeringatan = count($laporan['peringatan']);
    @endphp

    <div class="dokumen-laporan">
        <div class="d-flex flex-wrap justify-content-between align-items-end border-bottom pb-2 mb-3 gap-2">
            <div>
                <div class="fw-bold fs-5">Laporan Stok dan Mutasi Barang</div>
                <div class="text-muted small">Gudang Suku Cadang Kendaraan</div>
            </div>
            <div class="text-md-end small">
                Periode:
                <strong>{{ \Illuminate\Support\Carbon::parse($laporan['periode']['tanggal_awal'])->format('d-m-Y') }}</strong>
                s.d.
                <strong>{{ \Illuminate\Support\Carbon::parse($laporan['periode']['tanggal_akhir'])->format('d-m-Y') }}</strong><br>
                Dibuat: {{ $laporan['dibuat'] }} oleh {{ $namaPengguna }}
            </div>
        </div>

        <div class="row g-3 mb-2">
            <div class="col-6 col-md-3">
                <div class="card kartu-ringkasan h-100">
                    <div class="card-body">
                        <div class="text-muted small">Jenis barang</div>
                        <div class="angka">{{ count($laporan['baris']) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card kartu-ringkasan h-100">
                    <div class="card-body">
                        <div class="text-muted small">Total unit masuk (periode)</div>
                        <div class="angka text-success">{{ $laporan['total']['unit_masuk'] }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card kartu-ringkasan h-100">
                    <div class="card-body">
                        <div class="text-muted small">Total unit keluar (periode)</div>
                        <div class="angka text-primary">{{ $laporan['total']['unit_keluar'] }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card kartu-ringkasan h-100">
                    <div class="card-body">
                        <div class="text-muted small">Perlu restok</div>
                        <div class="angka text-warning-emphasis">{{ $jumlahPeringatan }}</div>
                    </div>
                </div>
            </div>
        </div>

        <p class="small text-muted mb-4">
            Total transaksi periode:
            {{ $laporan['total']['transaksi_masuk'] }} barang masuk dan
            {{ $laporan['total']['transaksi_keluar'] }} barang keluar.
        </p>

        @if (! $adaMutasi)
            <div class="alert alert-info" role="status">
                Tidak ada transaksi barang masuk maupun keluar pada periode ini. Mutasi bernilai nol.
            </div>
        @endif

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
                        @foreach ($laporan['baris'] as $nomor => $baris)
                            <tr>
                                <td>{{ $nomor + 1 }}</td>
                                <td class="fw-semibold">{{ $baris['barang']->kode_barang }}</td>
                                <td>{{ $baris['barang']->nama_barang }}</td>
                                <td>{{ $baris['barang']->satuan }}</td>
                                <td class="kolom-angka">{{ $baris['total_masuk'] }}</td>
                                <td class="kolom-angka">{{ $baris['total_keluar'] }}</td>
                                <td class="kolom-angka">{{ $baris['stok_akhir'] }}</td>
                                <td class="kolom-angka">{{ $baris['barang']->stok_minimum }}</td>
                                <td><x-status-badge :status="$baris['status']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light fw-semibold">
                        <tr>
                            <td colspan="4">Total</td>
                            <td class="kolom-angka">{{ $laporan['total']['unit_masuk'] }}</td>
                            <td class="kolom-angka">{{ $laporan['total']['unit_keluar'] }}</td>
                            <td class="kolom-angka">{{ $laporan['total']['stok'] }}</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <p class="small text-muted">
            Stok terkini adalah stok saat laporan dibuat, bukan stok historis pada akhir periode.
        </p>

        <h2 class="h6 fw-semibold mt-4">B. Peringatan Restok</h2>
        @if ($jumlahPeringatan === 0)
            <div class="alert alert-success" role="status">
                Tidak ada barang yang mencapai batas stok minimum.
            </div>
        @else
            <div class="card mb-4 border-warning">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-warning">
                            <tr>
                                <th>Kode</th>
                                <th>Nama Suku Cadang</th>
                                <th class="kolom-angka">Stok Terkini</th>
                                <th class="kolom-angka">Stok Min.</th>
                                <th class="kolom-angka">Kekurangan</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($laporan['peringatan'] as $peringatan)
                                <tr>
                                    <td class="fw-semibold">{{ $peringatan['barang']->kode_barang }}</td>
                                    <td>{{ $peringatan['barang']->nama_barang }}</td>
                                    <td class="kolom-angka">
                                        {{ $peringatan['barang']->jumlah_stok }} {{ $peringatan['barang']->satuan }}
                                    </td>
                                    <td class="kolom-angka">{{ $peringatan['barang']->stok_minimum }}</td>
                                    <td class="kolom-angka">{{ $peringatan['kekurangan'] }}</td>
                                    <td><x-status-badge :status="$peringatan['status']" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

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
                        @forelse ($laporan['detail_masuk'] as $transaksi)
                            <tr>
                                <td>{{ $transaksi->no_transaksi_masuk }}</td>
                                <td>{{ $transaksi->tanggal->format('d-m-Y') }}</td>
                                <td>{{ $transaksi->kode_barang }}</td>
                                <td>{{ $transaksi->barang->nama_barang }}</td>
                                <td class="kolom-angka">{{ $transaksi->jumlah }} {{ $transaksi->barang->satuan }}</td>
                                <td>{{ $transaksi->nama_pemasok }}</td>
                                <td>{{ $transaksi->no_surat_jalan }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-3">
                                    Tidak ada transaksi barang masuk pada periode ini.
                                </td>
                            </tr>
                        @endforelse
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
                        @forelse ($laporan['detail_keluar'] as $transaksi)
                            <tr>
                                <td>{{ $transaksi->no_transaksi_keluar }}</td>
                                <td>{{ $transaksi->tanggal->format('d-m-Y') }}</td>
                                <td>{{ $transaksi->kode_barang }}</td>
                                <td>{{ $transaksi->barang->nama_barang }}</td>
                                <td class="kolom-angka">{{ $transaksi->jumlah }} {{ $transaksi->barang->satuan }}</td>
                                <td>{{ $transaksi->nama_peminta }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-3">
                                    Tidak ada transaksi barang keluar pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
