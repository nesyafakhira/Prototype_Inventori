<div class="page-head mb-4">
    <h1 class="h3 mb-1">Laporan Stok dan Mutasi</h1>
    <p class="mb-0">Stok terkini, mutasi barang per periode, peringatan restok, dan peringatan kedaluwarsa.</p>
</div>

<div class="card mb-4">
    <div class="card-header fw-semibold">Periode Laporan</div>
    <div class="card-body">
        <form method="get" action="{{ route('laporan.hasil') }}" class="row g-3 align-items-start" novalidate>
            @foreach (['tanggal_awal' => 'Tanggal Awal', 'tanggal_akhir' => 'Tanggal Akhir'] as $kolom => $label)
                <div class="col-md-4">
                    <label for="{{ $kolom }}" class="form-label">{{ $label }}</label>
                    <input type="date" id="{{ $kolom }}" name="{{ $kolom }}" required
                           class="form-control @error($kolom) is-invalid @enderror" value="{{ old($kolom, $periode[$kolom]) }}">
                    @error($kolom) <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            @endforeach
            <div class="col-md-4 d-flex flex-wrap gap-2 tombol-periode">
                <button type="submit" class="btn btn-primary flex-grow-1">Tampilkan Laporan</button>
                @isset($laporan)
                    <a href="{{ route('laporan.cetak', $periode) }}" target="_blank" rel="noopener" class="btn btn-outline-primary">Cetak</a>
                @endisset
            </div>
        </form>
    </div>
</div>
