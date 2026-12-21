<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\StatusStok;
use App\Models\DataBarang;
use Illuminate\Contracts\View\View;

final class StokMinimumController
{
    public function index(): View
    {
        $daftarBarang = DataBarang::query()
            ->perluRestok()
            ->orderBy('kode_barang')
            ->get();

        $ringkasan = [
            'perlu_restok' => 0,
            'stok_habis' => 0,
        ];

        foreach ($daftarBarang as $barang) {
            match ($barang->statusStok()) {
                StatusStok::PerluRestok => $ringkasan['perlu_restok']++,
                StatusStok::Habis => $ringkasan['stok_habis']++,
                StatusStok::Aman => null,
            };
        }

        return view('stok.minimum', [
            'daftarBarang' => $daftarBarang,
            'ringkasan' => $ringkasan,
        ]);
    }
}
