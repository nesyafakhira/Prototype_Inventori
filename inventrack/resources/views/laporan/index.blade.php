@extends('layouts.app')

@section('judul', 'Laporan Stok dan Mutasi')

@section('content')
    @include('laporan._periode')

    <div class="text-center text-muted py-5">Pilih periode, lalu klik <strong>Tampilkan Laporan</strong>.</div>
@endsection
