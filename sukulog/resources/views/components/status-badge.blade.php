@props(['status'])

@php
    /** @var \App\Enums\StatusStok $status */
@endphp

<span class="badge text-bg-{{ $status->badgeClass() }}">{{ $status->label() }}</span>
