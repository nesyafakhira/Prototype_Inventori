@props(['tipe' => 'info'])

@php
    $tipeValid = in_array($tipe, ['success', 'danger', 'warning', 'info'], true) ? $tipe : 'info';
@endphp

<div class="alert alert-{{ $tipeValid }} alert-dismissible fade show d-print-none" role="alert">
    {{ $slot }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
</div>
