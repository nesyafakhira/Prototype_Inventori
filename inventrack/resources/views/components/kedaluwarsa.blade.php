{{-- Tanggal kedaluwarsa satu batch beserta peringatannya. --}}
@props(['batch'])

@if ($batch?->tanggal_kedaluwarsa === null)
    <span class="text-muted">&ndash;</span>
@else
    <span class="text-nowrap">{{ $batch->tanggal_kedaluwarsa->format('d-m-Y') }}</span>
    @if ($batch->sudahKedaluwarsa())
        <span class="badge text-bg-danger">Kedaluwarsa</span>
    @elseif ($batch->segeraKedaluwarsa())
        <span class="badge text-bg-warning">Segera</span>
    @endif
@endif
