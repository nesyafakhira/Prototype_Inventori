@extends('layouts.app')

@section('judul', 'Daftar Barang')

@section('content')
    <div class="page-head mb-4">
        <h1 class="h3 mb-1">Daftar Barang</h1>
        <p class="text-muted mb-0">Informasi stok suku cadang terkini di gudang.</p>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="card kartu-ringkasan h-100">
                <div class="card-body">
                    <div class="text-muted small">Jenis barang</div>
                    <div class="angka">{{ $ringkasan['total_barang'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card kartu-ringkasan h-100">
                <div class="card-body">
                    <div class="text-muted small">Perlu restok</div>
                    <div class="angka text-warning-emphasis">{{ $ringkasan['perlu_restok'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card kartu-ringkasan h-100">
                <div class="card-body">
                    <div class="text-muted small">Stok habis</div>
                    <div class="angka text-danger">{{ $ringkasan['stok_habis'] }}</div>
                </div>
            </div>
        </div>
    </div>

    @if ($ringkasan['perlu_restok'] > 0 || $ringkasan['stok_habis'] > 0)
        <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2" role="alert">
            <span>
                <strong>{{ $ringkasan['perlu_restok'] }} barang</strong> perlu restok
                dan <strong>{{ $ringkasan['stok_habis'] }} barang</strong> habis.
            </span>
            <a href="{{ route('stok.minimum') }}" class="btn btn-sm btn-outline-dark">Lihat barang</a>
        </div>
    @endif

    <form method="get" action="{{ route('stok.index') }}" class="row g-2 mb-3 filter-bar"
          id="form-cari-stok" data-live-search>
        <div class="col-md-6">
            <label for="cari" class="visually-hidden">Cari barang</label>
            <input type="search" id="cari" name="cari" class="form-control" maxlength="100"
                   placeholder="Cari kode, nama, atau kategori" value="{{ $kataKunci }}"
                   autocomplete="off" aria-controls="hasil-stok">
        </div>
        <div class="col-md-3">
            <label for="status" class="visually-hidden">Filter status</label>
            <select id="status" name="status" class="form-select">
                <option value="">Semua status</option>
                @foreach (\App\Enums\StatusStok::cases() as $opsiStatus)
                    <option value="{{ $opsiStatus->value }}" @selected($filterStatus === $opsiStatus)>
                        {{ $opsiStatus->label() }}
                    </option>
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
