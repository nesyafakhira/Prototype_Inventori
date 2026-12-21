<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\StatusStok;
use App\Models\DataBarang;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class StokController
{
    public function index(Request $request): View|Response
    {
        $parameterCari = $request->query('cari');
        $kataKunci = is_string($parameterCari) ? mb_substr(trim($parameterCari), 0, 100) : '';

        $parameterStatus = $request->query('status');
        $filterStatus = is_string($parameterStatus) ? StatusStok::tryFrom($parameterStatus) : null;

        $daftarBarang = DataBarang::query()
            ->cari($kataKunci)
            ->when(
                $filterStatus !== null,
                static fn (Builder $query): Builder => $query->denganStatus($filterStatus),
            )
            ->orderBy('kode_barang')
            ->get();

        $ringkasan = [
            'total_barang' => DataBarang::query()->count(),
            'perlu_restok' => DataBarang::query()->denganStatus(StatusStok::PerluRestok)->count(),
            'stok_habis' => DataBarang::query()->denganStatus(StatusStok::Habis)->count(),
        ];

        $data = [
            'daftarBarang' => $daftarBarang,
            'ringkasan' => $ringkasan,
            'kataKunci' => $kataKunci,
            'filterStatus' => $filterStatus,
        ];

        if ($request->query('partial') === '1') {
            return response()->view('stok._hasil', $data);
        }

        return view('stok.index', $data);
    }
}
