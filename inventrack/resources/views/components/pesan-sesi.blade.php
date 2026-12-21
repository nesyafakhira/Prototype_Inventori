{{-- Pesan hasil proses yang dititipkan boundary lewat sesi. --}}
@foreach (['success', 'danger', 'warning', 'info'] as $tipe)
    @if (session()->has($tipe))
        <x-alert :tipe="$tipe">
            {{ session($tipe) }}
            @if ($tipe === 'success' && session()->has('tautan'))
                <a href="{{ session('tautan')['url'] }}" class="alert-link ms-1">{{ session('tautan')['label'] }}</a>
            @endif
        </x-alert>
    @endif
@endforeach
