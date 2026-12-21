@extends($tataLetak)

@section('judul', 'Laporan Stok dan Mutasi')

@section('content')
    @if ($cetak)
        <div class="dokumen-aksi dokumen-aksi-lebar d-print-none">
            <a href="{{ route('laporan.hasil', $periode) }}" class="btn btn-outline-secondary">&larr; Kembali</a>
            <button type="button" class="btn btn-primary" onclick="window.print()">Cetak Laporan</button>
        </div>
    @else
        @include('laporan._periode')
    @endif

    <div class="dokumen-laporan">
        <div class="d-flex flex-wrap justify-content-between align-items-end border-bottom pb-2 mb-3 gap-2">
            <div>
                <div class="fw-bold fs-5">Laporan Stok dan Mutasi Barang</div>
                <div class="text-muted small">Gudang Suku Cadang Kendaraan</div>
            </div>
            <div class="text-md-end small">
                Periode: <strong>{{ \Illuminate\Support\Carbon::parse($periode['tanggal_awal'])->format('d-m-Y') }}</strong>
                s.d. <strong>{{ \Illuminate\Support\Carbon::parse($periode['tanggal_akhir'])->format('d-m-Y') }}</strong><br>
                Dibuat: {{ now()->format('d-m-Y H:i') }} oleh {{ auth()->user()->nama_lengkap }}
            </div>
        </div>

        <div class="row g-3 mb-4">
            @foreach ([
                ['Jenis barang', $laporan['stok']->count(), ''],
                ['Total masuk (periode)', $laporan['total']['masuk'], 'text-success'],
                ['Total keluar (periode)', $laporan['total']['keluar'], 'text-primary'],
                ['Perlu restok', $laporan['restok']['daftar']->count(), 'text-warning-emphasis'],
            ] as [$label, $angka, $kelas])
                <div class="col-6 col-md-3">
                    <div class="card kartu-ringkasan h-100">
                        <div class="card-body">
                            <div class="text-muted small">{{ $label }}</div>
                            <div class="angka {{ $kelas }}">{{ $angka }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($laporan['mutasi']['keterangan'] !== null)
            <div class="alert alert-info" role="status">{{ $laporan['mutasi']['keterangan'] }}</div>
        @endif

        <h2 class="h6">A. Stok dan Mutasi per Barang</h2>
        <div class="card mb-2">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode</th>
                            <th>Nama Suku Cadang</th>
                            <th>Satuan</th>
                            <th class="kolom-angka">Masuk</th>
                            <th class="kolom-angka">Keluar</th>
                            <th class="kolom-angka">Stok Terkini</th>
                            <th class="kolom-angka">Kedaluwarsa</th>
                            <th class="kolom-angka">Stok Min.</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($laporan['stok'] as $barang)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="fw-semibold text-nowrap">{{ $barang->kode_barang }}</td>
                                <td>{{ $barang->nama_barang }}</td>
                                <td>{{ $barang->satuan }}</td>
                                <td class="kolom-angka">{{ $laporan['mutasi']['masuk'][$barang->kode_barang] ?? 0 }}</td>
                                <td class="kolom-angka">{{ $laporan['mutasi']['keluar'][$barang->kode_barang] ?? 0 }}</td>
                                <td class="kolom-angka">{{ $barang->stok_layak }}</td>
                                <td class="kolom-angka">{{ $barang->stok_kedaluwarsa }}</td>
                                <td class="kolom-angka">{{ $barang->stok_minimum }}</td>
                                <td><x-status-badge :status="$barang->status_stok" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4">Total</td>
                            <td class="kolom-angka">{{ $laporan['total']['masuk'] }}</td>
                            <td class="kolom-angka">{{ $laporan['total']['keluar'] }}</td>
                            <td class="kolom-angka">{{ $laporan['total']['stok'] }}</td>
                            <td class="kolom-angka">{{ $laporan['total']['kedaluwarsa'] }}</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <p class="small text-muted">
            Stok terkini adalah stok yang dapat dikeluarkan saat laporan dibuat, bukan stok historis pada akhir periode.
            Barang kedaluwarsa dihitung terpisah.
        </p>

        <h2 class="h6">B. Peringatan Restok</h2>
        @if ($laporan['restok']['keterangan'] !== null)
            <div class="alert alert-success" role="status">{{ $laporan['restok']['keterangan'] }}</div>
        @else
            <div class="card mb-4">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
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
                            @foreach ($laporan['restok']['daftar'] as $barang)
                                <tr>
                                    <td class="fw-semibold text-nowrap">{{ $barang->kode_barang }}</td>
                                    <td>{{ $barang->nama_barang }}</td>
                                    <td class="kolom-angka">{{ $barang->stok_layak }} {{ $barang->satuan }}</td>
                                    <td class="kolom-angka">{{ $barang->stok_minimum }}</td>
                                    <td class="kolom-angka">{{ $barang->stok_minimum - $barang->stok_layak }}</td>
                                    <td><x-status-badge :status="$barang->status_stok" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <h2 class="h6">C. Peringatan Kedaluwarsa</h2>
        @if ($laporan['kedaluwarsa']->isEmpty())
            <div class="alert alert-success" role="status">
                Tidak ada batch yang kedaluwarsa atau akan kedaluwarsa dalam {{ \App\Models\BatchStok::HARI_PERINGATAN }} hari.
            </div>
        @else
            <div class="card mb-4">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Batch</th>
                                <th>Kode</th>
                                <th>Nama Suku Cadang</th>
                                <th>Tanggal Masuk</th>
                                <th>Kedaluwarsa</th>
                                <th class="kolom-angka">Sisa</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($laporan['kedaluwarsa'] as $batch)
                                <tr>
                                    <td>#{{ $batch->id_batch }}</td>
                                    <td class="fw-semibold text-nowrap">{{ $batch->kode_barang }}</td>
                                    <td>{{ $batch->barang->nama_barang }}</td>
                                    <td class="text-nowrap">{{ $batch->tanggal_masuk->format('d-m-Y') }}</td>
                                    <td><x-kedaluwarsa :batch="$batch" /></td>
                                    <td class="kolom-angka">{{ $batch->jumlah_sisa }} {{ $batch->barang->satuan }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <h2 class="h6">D. Rincian Barang Masuk</h2>
        <div class="card mb-4">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>No. Trans.</th>
                            <th>Tanggal</th>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th class="kolom-angka">Jumlah</th>
                            <th>Kedaluwarsa</th>
                            <th>Pemasok</th>
                            <th>No. Surat Jalan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($laporan['mutasi']['rincian_masuk'] as $transaksi)
                            <tr>
                                <td>{{ $transaksi->no_transaksi_masuk }}</td>
                                <td class="text-nowrap">{{ $transaksi->tanggal->format('d-m-Y') }}</td>
                                <td class="text-nowrap">{{ $transaksi->kode_barang }}</td>
                                <td>{{ $transaksi->barang->nama_barang }}</td>
                                <td class="kolom-angka">{{ $transaksi->jumlah }} {{ $transaksi->barang->satuan }}</td>
                                <td>{{ $transaksi->batchStok?->tanggal_kedaluwarsa?->format('d-m-Y') ?? '–' }}</td>
                                <td class="text-break">{{ $transaksi->nama_pemasok }}</td>
                                <td class="text-break">{{ $transaksi->no_surat_jalan }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-3">Tidak ada transaksi barang masuk pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <h2 class="h6">E. Rincian Barang Keluar</h2>
        <div class="card mb-4">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>No. Trans.</th>
                            <th>Tanggal</th>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th class="kolom-angka">Jumlah</th>
                            <th>Batch yang Diambil</th>
                            <th>Nama Peminta</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($laporan['mutasi']['rincian_keluar'] as $transaksi)
                            <tr>
                                <td>{{ $transaksi->no_transaksi_keluar }}</td>
                                <td class="text-nowrap">{{ $transaksi->tanggal->format('d-m-Y') }}</td>
                                <td class="text-nowrap">{{ $transaksi->kode_barang }}</td>
                                <td>{{ $transaksi->barang->nama_barang }}</td>
                                <td class="kolom-angka">{{ $transaksi->jumlah }} {{ $transaksi->barang->satuan }}</td>
                                <td><x-pemakaian-batch :daftar="$transaksi->pemakaianBatch" /></td>
                                <td>{{ $transaksi->nama_peminta }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-3">Tidak ada transaksi barang keluar pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
