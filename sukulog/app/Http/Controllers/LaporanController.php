<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\LaporanRequest;
use App\Models\AkunPengguna;
use App\Services\LaporanService;
use Illuminate\Contracts\View\View;

final class LaporanController
{
    public function __construct(
        private readonly LaporanService $laporanService,
    ) {}

    public function index(LaporanRequest $request): View
    {
        $validated = $request->validated();

        $laporan = $this->laporanService->susun(
            (string) $validated['tanggal_awal'],
            (string) $validated['tanggal_akhir'],
        );

        $pengguna = $request->user();

        return view('laporan.index', [
            'laporan' => $laporan,
            'cetak' => $request->boolean('cetak'),
            'namaPengguna' => $pengguna instanceof AkunPengguna ? $pengguna->nama_lengkap : '',
        ]);
    }
}
