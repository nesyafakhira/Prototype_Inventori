@props(['status'])

<span class="badge {{ $status->kelasBadge() }}">{{ $status->label() }}</span>
