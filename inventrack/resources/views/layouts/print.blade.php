{{-- Tampilan A4 tanpa menu; dialog cetak dibuka otomatis bila $cetak bernilai true. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.kepala')
</head>
<body class="print-shell">
<main class="container py-4 py-md-5">
    @yield('content')
</main>
@if ($cetak ?? false)
    <script>window.addEventListener('load', () => window.print());</script>
@endif
</body>
</html>
