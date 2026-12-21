@php
    /** @var \App\Models\AkunPengguna $penggunaAktif */
    $penggunaAktif = auth()->user();
    $peranAktif = $penggunaAktif?->peran;
    $menuNavigasi = $peranAktif?->menu() ?? [];
    $tautanBrand = $peranAktif !== null ? route($peranAktif->berandaRoute()) : route('login');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Inventori Gudang') - Inventori Gudang Suku Cadang</title>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
</head>
<body class="d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary d-print-none">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="{{ $tautanBrand }}">Inventori Gudang</a>
        @if ($penggunaAktif !== null && $peranAktif !== null)
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navUtama"
                    aria-controls="navUtama" aria-expanded="false" aria-label="Buka menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navUtama">
                <ul class="navbar-nav me-auto">
                    @foreach ($menuNavigasi as $namaRoute => $labelMenu)
                        @php($aktif = request()->routeIs($namaRoute))
                        <li class="nav-item">
                            <a class="nav-link{{ $aktif ? ' active' : '' }}" href="{{ route($namaRoute) }}"
                               @if ($aktif) aria-current="page" @endif>{{ $labelMenu }}</a>
                        </li>
                    @endforeach
                </ul>
                <div class="d-flex align-items-center gap-3 text-white">
                    <span class="small lh-sm">
                        <span class="fw-semibold">{{ $penggunaAktif->nama_lengkap }}</span><br>
                        <span class="opacity-75">{{ $peranAktif->label() }}</span>
                    </span>
                    <form method="post" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-light">Logout</button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</nav>
<main class="container py-4 flex-grow-1">
    @foreach (['success', 'danger', 'warning', 'info'] as $tipeFlash)
        @if (session()->has($tipeFlash))
            <x-alert :tipe="$tipeFlash">{{ session($tipeFlash) }}</x-alert>
        @endif
    @endforeach

    @yield('content')
</main>
<footer class="border-top bg-white py-3 mt-auto d-print-none">
    <div class="container small text-muted">
        Sistem Informasi Inventori Gudang Suku Cadang Kendaraan &middot; Kelompok Waterfall &middot; {{ date('Y') }}
    </div>
</footer>
<script src="{{ asset('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
