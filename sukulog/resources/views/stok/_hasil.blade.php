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
                            <td><x-status-badge :status="$barang->statusStok()" /></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Tidak ada barang yang sesuai pencarian.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer small text-muted">
            Menampilkan {{ $daftarBarang->count() }} dari {{ $ringkasan['total_barang'] }} barang.
        </div>
    </div>
