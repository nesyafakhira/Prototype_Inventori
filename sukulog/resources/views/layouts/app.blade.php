@php
    /** @var \App\Models\AkunPengguna $penggunaAktif */
    $penggunaAktif = auth()->user();
    $peranAktif = $penggunaAktif?->peran;
    $menuNavigasi = $peranAktif?->menu() ?? [];
    $tautanBrand = $peranAktif !== null ? route($peranAktif->berandaRoute()) : route('login');
    $inisialPengguna = $penggunaAktif !== null
        ? mb_strtoupper(mb_substr(trim($penggunaAktif->nama_lengkap), 0, 1))
        : '';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#13232f">
    <title>@yield('judul', 'Beranda') - {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
</head>
<body class="app-shell d-flex flex-column min-vh-100">
<header class="app-header d-print-none">
    <nav class="navbar navbar-expand-lg navbar-dark app-navbar" aria-label="Navigasi utama">
        <div class="container">
            <a class="navbar-brand app-brand" href="{{ $tautanBrand }}">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                         stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3 4 7.5v9L12 21l8-4.5v-9L12 3Z"/>
                        <path d="m4 7.5 8 4.5 8-4.5"/>
                        <path d="M12 12v9"/>
                    </svg>
                </span>
                <span>{{ config('app.name') }}</span>
            </a>
            @if ($penggunaAktif !== null && $peranAktif !== null)
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navUtama"
                        aria-controls="navUtama" aria-expanded="false" aria-label="Buka menu">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navUtama">
                    <ul class="navbar-nav me-auto app-nav">
                        @foreach ($menuNavigasi as $namaRoute => $labelMenu)
                            @php($aktif = request()->routeIs($namaRoute))
                            <li class="nav-item">
                                <a class="nav-link{{ $aktif ? ' active' : '' }}" href="{{ route($namaRoute) }}"
                                   @if ($aktif) aria-current="page" @endif>{{ $labelMenu }}</a>
                            </li>
                        @endforeach
                    </ul>
                    <div class="app-user">
                        <span class="user-avatar" aria-hidden="true">{{ $inisialPengguna }}</span>
                        <span class="user-meta">
                            <span class="user-name">{{ $penggunaAktif->nama_lengkap }}</span>
                            <span class="user-role">{{ $peranAktif->label() }}</span>
                        </span>
                        <form method="post" action="{{ route('logout') }}" class="m-0">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-light app-logout">Logout</button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </nav>
</header>
<main class="container app-main py-4 flex-grow-1">
    @foreach (['success', 'danger', 'warning', 'info'] as $tipeFlash)
        @if (session()->has($tipeFlash))
            <x-alert :tipe="$tipeFlash">{{ session($tipeFlash) }}</x-alert>
        @endif
    @endforeach

    @yield('content')
</main>
<footer class="app-footer d-print-none">
    <div class="container app-footer-inner">
        <span class="app-footer-brand">{{ config('app.name') }}</span>
        <span class="app-footer-desc">Sistem Informasi Inventori Gudang Suku Cadang Kendaraan</span>
        <span>&copy; {{ date('Y') }}</span>
    </div>
</footer>
<script src="{{ asset('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
@stack('skrip')
</body>
</html>
