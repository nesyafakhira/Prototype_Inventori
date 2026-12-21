<footer class="app-footer d-print-none">
    <div class="container app-footer-inner">
        <span class="app-footer-brand">{{ config('app.name') }}</span>
        <span class="app-footer-desc">Sistem Informasi Inventori Gudang Suku Cadang Kendaraan &middot; Kelompok Waterfall</span>
        <span>&copy; {{ date('Y') }}</span>
    </div>
</footer>
<script src="{{ asset('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
@stack('skrip')
