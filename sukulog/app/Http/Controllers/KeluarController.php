<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\StokTidakCukupException;
use App\Http\Requests\StoreBarangKeluarRequest;
use App\Models\AkunPengguna;
use App\Models\BarangKeluar;
use App\Models\DataBarang;
use App\Services\Dto\ProsesBarangKeluarData;
use App\Services\FifoInventoryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

final class KeluarController
{
    public function __construct(
        private readonly FifoInventoryService $fifoInventoryService,
    ) {}

    public function index(Request $request): View
    {
        $pengguna = $request->user();
        $namaPeminta = $pengguna instanceof AkunPengguna ? $pengguna->nama_lengkap : '';

        $daftarBarang = DataBarang::query()
            ->orderBy('kode_barang')
            ->get();

        $riwayatKeluar = BarangKeluar::query()
            ->with('barang')
            ->orderByDesc('tanggal')
            ->orderByDesc('no_transaksi_keluar')
            ->get();

        return view('barang-keluar.index', [
            'daftarBarang' => $daftarBarang,
            'riwayatKeluar' => $riwayatKeluar,
            'namaPeminta' => $namaPeminta,
        ]);
    }

    public function store(StoreBarangKeluarRequest $request): RedirectResponse
    {
        $pengguna = $request->user();

        if (! $pengguna instanceof AkunPengguna) {
            abort(403, 'Akun pengguna tidak dikenali.');
        }

        $validated = $request->validated();

        $data = new ProsesBarangKeluarData(
            tanggal: (string) $validated['tanggal'],
            kodeBarang: (string) $validated['kode_barang'],
            jumlah: (int) $validated['jumlah'],
            namaPeminta: $pengguna->nama_lengkap,
        );

        try {
            $hasil = $this->fifoInventoryService->prosesBarangKeluar($data);
        } catch (StokTidakCukupException $e) {
            return redirect()
                ->route('barang-keluar.index')
                ->withInput()
                ->with('danger', sprintf(
                    'Ditolak: stok tidak cukup. Diminta %d, stok tersedia %d. Stok tidak berubah.',
                    $e->jumlahDiminta,
                    $e->stokTersedia,
                ));
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('barang-keluar.index')
                ->withInput()
                ->with(
                    'danger',
                    'Transaksi gagal disimpan karena kesalahan sistem. '
                    . 'Tidak ada data maupun stok yang berubah.',
                );
        }

        $pesan = sprintf(
            'Disetujui: barang keluar No. %d tercatat. Stok %s berkurang %d, sisa %d.',
            $hasil->noTransaksi,
            $data->kodeBarang,
            $data->jumlah,
            $hasil->sisaStok,
        );

        if ($hasil->perluRestok) {
            $pesan .= ' Stok barang ini sekarang berada pada atau di bawah batas minimum dan perlu restok.';
        }

        return redirect()
            ->route('barang-keluar.index')
            ->with($hasil->perluRestok ? 'warning' : 'success', $pesan);
    }
}
