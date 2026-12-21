{{-- Batch yang dipakai satu transaksi barang keluar, sesuai urutan pengambilannya. --}}
@props(['daftar'])

<ul class="daftar-batch">
    @foreach ($daftar as $pemakaian)
        <li>
            <strong>{{ $pemakaian->jumlah }}</strong> dari batch #{{ $pemakaian->id_batch }}
            <span class="text-muted">
                (masuk {{ $pemakaian->batchStok->tanggal_masuk->format('d-m-Y') }}@if ($pemakaian->batchStok->tanggal_kedaluwarsa !== null), kedaluwarsa {{ $pemakaian->batchStok->tanggal_kedaluwarsa->format('d-m-Y') }}@endif)
            </span>
        </li>
    @endforeach
</ul>
