@props(['tipe' => 'info'])

<div class="alert alert-{{ $tipe }} alert-dismissible fade show d-print-none" role="alert">
    {{ $slot }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
</div>
