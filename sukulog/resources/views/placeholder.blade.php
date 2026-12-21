@extends('layouts.app')

@section('judul', $judul ?? 'Halaman')

@section('content')
    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h1 class="h4 mb-2">{{ $judul ?? 'Halaman' }}</h1>
                    <p class="text-muted mb-0">Halaman ini akan tersedia pada fase berikutnya.</p>
                </div>
            </div>
        </div>
    </div>
@endsection
