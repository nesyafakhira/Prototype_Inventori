@php
    $penggunaAktif = auth()->user();
    $peranAktif = $penggunaAktif->peran;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.kepala')
</head>
<body class="d-flex flex-column min-vh-100">
<header class="app-header d-print-none">
    <nav class="navbar navbar-expand-lg navbar-dark app-navbar" aria-label="Navigasi utama">
        <div class="container">
            <a class="navbar-brand app-brand" href="{{ route($peranAktif->berandaRoute()) }}">
                <img src="{{ asset('assets/images/inventrack-logo-gelap.svg') }}" alt="{{ config('app.name') }}" class="brand-logo">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navUtama"
                    aria-controls="navUtama" aria-expanded="false" aria-label="Buka menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navUtama">
                <ul class="navbar-nav me-auto app-nav">
                    @foreach ($peranAktif->menu() as $namaRoute => $labelMenu)
                        @php($aktif = request()->routeIs(str($namaRoute)->before('.').'.*'))
                        <li class="nav-item">
                            <a class="nav-link{{ $aktif ? ' active' : '' }}" href="{{ route($namaRoute) }}"
                               @if ($aktif) aria-current="page" @endif>{{ $labelMenu }}</a>
                        </li>
                    @endforeach
                </ul>
                <div class="app-user">
                    <span class="user-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($penggunaAktif->nama_lengkap, 0, 1)) }}</span>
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
        </div>
    </nav>
</header>
<main class="container app-main py-4 flex-grow-1">
    <x-pesan-sesi />

    @yield('content')
</main>
@include('layouts.kaki')
</body>
</html>
