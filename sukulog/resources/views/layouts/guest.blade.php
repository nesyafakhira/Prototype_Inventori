<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#13232f">
    <title>@yield('judul', 'Login') - {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
</head>
<body class="guest-shell d-flex flex-column min-vh-100">
<main class="container guest-main flex-grow-1 d-flex align-items-center py-5">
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
</body>
</html>
