<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.kepala')
</head>
<body class="d-flex flex-column min-vh-100">
<main class="container guest-main flex-grow-1 d-flex align-items-center py-5">
    @yield('content')
</main>
@include('layouts.kaki')
</body>
</html>
