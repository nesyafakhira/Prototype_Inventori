@isset($pesan)
    <div class="card">
        <div class="card-body text-center text-muted py-5">{{ $pesan }}</div>
    </div>
@else
    <div class="row g-3 mb-4">
        @foreach ([
            ['Jenis barang', $ringkasan['total_barang'], ''],
            ['Perlu restok', $ringkasan['perlu_restok'], 'text-warning-emphasis'],
            ['Stok habis', $ringkasan['stok_habis'], 'text-danger'],
            ['Kedaluwarsa / segera', $ringkasan['peringatan_kedaluwarsa'], 'text-warning-emphasis'],
        ] as [$label, $angka, $kelas])
            <div class="col-6 col-lg-3">
                <div class="card kartu-ringkasan h-100">
                    <div class="card-body">
                        <div class="text-muted small">{{ $label }}</div>
                        <div class="angka {{ $kelas }}">{{ $angka }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if ($ringkasan['perlu_restok'] > 0)
        <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2" role="alert">
            <span><strong>{{ $ringkasan['perlu_restok'] }} barang</strong> berada pada atau di bawah stok minimum dan perlu restok.</span>
            <a href="{{ route('stok.cari', ['status' => 'restok']) }}" class="btn btn-sm btn-outline-dark">Lihat barang</a>
        </div>
    @endif

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode</th>
                        <th>Nama Suku Cadang</th>
                        <th>Kategori</th>
                        <th class="kolom-angka">Stok</th>
                        <th class="kolom-angka">Stok Min.</th>
                        <th>Kedaluwarsa Terdekat</th>
                        <th>Status</th>
                        <th class="text-end">Batch</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($daftarBarang as $barang)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td class="fw-semibold text-nowrap">{{ $barang->kode_barang }}</td>
                            <td>{{ $barang->nama_barang }}</td>
                            <td>{{ $barang->kategori }}</td>
                            <td class="kolom-angka">
                                {{ $barang->stok_layak }} {{ $barang->satuan }}
                                @if ($barang->stok_kedaluwarsa > 0)
                                    <div class="small text-danger">+{{ $barang->stok_kedaluwarsa }} kedaluwarsa</div>
                                @endif
                            </td>
                            <td class="kolom-angka">{{ $barang->stok_minimum }}</td>
                            <td><x-kedaluwarsa :batch="$barang->batchTersedia->first()" /></td>
                            <td><x-status-badge :status="$barang->status_stok" /></td>
                            <td class="text-end">
                                @if ($barang->batchTersedia->isNotEmpty())
                                    <button type="button" class="btn btn-sm btn-outline-secondary collapsed" data-bs-toggle="collapse"
                                            data-bs-target="#batch-{{ $loop->iteration }}" aria-expanded="false"
                                            aria-controls="batch-{{ $loop->iteration }}">{{ $barang->batchTersedia->count() }} batch</button>
                                @else
                                    <span class="text-muted">&ndash;</span>
                                @endif
                            </td>
                        </tr>
                        @if ($barang->batchTersedia->isNotEmpty())
                            <tr class="baris-batch">
                                <td colspan="9" class="p-0">
                                    <div class="collapse" id="batch-{{ $loop->iteration }}">
                                        <div class="isi-batch">
                                            <div class="small fw-semibold mb-2">Urutan keluar {{ $barang->kode_barang }}</div>
                                            <ol class="daftar-batch">
                                                @foreach ($barang->batchTersedia as $batch)
                                                    <li>
                                                        <strong>{{ $batch->jumlah_sisa }} {{ $barang->satuan }}</strong>
                                                        &middot; batch #{{ $batch->id_batch }}
                                                        &middot; masuk {{ $batch->tanggal_masuk->format('d-m-Y') }}
                                                        &middot; {{ $batch->no_transaksi_masuk === null ? 'saldo awal' : 'transaksi masuk No. '.$batch->no_transaksi_masuk }}
                                                        @if ($batch->tanggal_kedaluwarsa !== null)
                                                            &middot; kedaluwarsa <x-kedaluwarsa :batch="$batch" />
                                                        @endif
                                                        @if ($batch->sudahKedaluwarsa())
                                                            <span class="text-danger">tidak dapat dikeluarkan</span>
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ol>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer small">Menampilkan {{ $daftarBarang->count() }} barang.</div>
    </div>
@endisset
