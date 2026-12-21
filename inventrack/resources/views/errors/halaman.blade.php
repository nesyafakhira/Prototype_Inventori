{{-- Dasar halaman galat; tidak memakai basis data maupun sesi. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.kepala')
</head>
<body class="d-flex flex-column min-vh-100">
<main class="container guest-main flex-grow-1 d-flex align-items-center py-5">
    <div class="login-shell mx-auto w-100">
        <div class="login-brand">
            <img src="{{ asset('assets/images/inventrack-logo.svg') }}" alt="{{ config('app.name') }}" class="login-logo">
        </div>
        <div class="card kartu-login">
            <div class="card-body p-4 p-md-5">
                <h1 class="h4 mb-2">@yield('judul')</h1>
                <p class="mb-4">@yield('uraian')</p>
                <a href="{{ url('/') }}" class="btn btn-primary">Kembali ke halaman utama</a>
            </div>
        </div>
    </div>
</main>
</body>
</html>
