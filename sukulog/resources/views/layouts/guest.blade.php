<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Login') - Inventori Gudang Suku Cadang</title>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
</head>
<body class="d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary d-print-none">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="{{ route('login') }}">Inventori Gudang</a>
    </div>
</nav>
<main class="container py-4 flex-grow-1">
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
