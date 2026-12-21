@extends('layouts.app')

@section('judul', 'Daftar Barang')

@section('content')
    <div class="page-head mb-4">
        <h1 class="h3 mb-1">Daftar Barang</h1>
        <p class="mb-0">Informasi stok suku cadang terkini di gudang.</p>
    </div>

    <form method="get" action="{{ route('stok.cari') }}" class="row g-2 mb-4 mx-0 filter-bar" id="form-cari-stok">
        <div class="col-md-6">
            <label for="cari" class="visually-hidden">Cari barang</label>
            <input type="search" id="cari" name="cari" class="form-control" maxlength="100" autocomplete="off"
                   placeholder="Cari kode, nama, atau kategori" value="{{ $kriteria['cari'] }}" aria-controls="hasil-stok">
        </div>
        <div class="col-md-3">
            <label for="status" class="visually-hidden">Filter status</label>
            <select id="status" name="status" class="form-select">
                <option value="">Semua status</option>
                @foreach (['restok' => 'Perlu restok', 'habis' => 'Habis', 'aman' => 'Aman', 'kedaluwarsa' => 'Kedaluwarsa / segera'] as $nilai => $label)
                    <option value="{{ $nilai }}" @selected($kriteria['status'] === $nilai)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">Cari</button>
            <a href="{{ route('stok.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>

    <div id="hasil-stok" aria-live="polite">
        @include('stok._hasil')
    </div>
@endsection

@push('skrip')
    <script src="{{ asset('assets/js/stok-cari.js') }}"></script>
@endpush
