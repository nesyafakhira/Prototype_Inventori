<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\HasilPemeriksaan;
use App\Http\Requests\StoreBarangMasukRequest;
use App\Models\AkunPengguna;
use App\Models\BarangMasuk;
use App\Models\DataBarang;
use App\Services\Dto\CatatBarangMasukData;
use App\Services\FifoInventoryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

final class MasukController
{
    public function __construct(
        private readonly FifoInventoryService $fifoInventoryService,
    ) {}

    public function index(): View
    {
        $daftarBarang = DataBarang::query()
            ->orderBy('kode_barang')
            ->get();

        $riwayatMasuk = BarangMasuk::query()
            ->with('barang')
            ->orderByDesc('tanggal')
            ->orderByDesc('no_transaksi_masuk')
            ->get();

        return view('barang-masuk.index', [
            'daftarBarang' => $daftarBarang,
            'riwayatMasuk' => $riwayatMasuk,
        ]);
    }

    public function store(StoreBarangMasukRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $hasilPemeriksaan = HasilPemeriksaan::from((string) $validated['hasil_pemeriksaan']);

        if (! $hasilPemeriksaan->bolehDisimpan()) {
            return redirect()
                ->route('barang-masuk.index')
                ->with(
                    'danger',
                    'Penerimaan ditolak karena hasil pemeriksaan tidak sesuai. '
                    . 'Transaksi tidak dicatat dan stok tidak berubah.',
                );
        }

        $data = new CatatBarangMasukData(
            tanggal: (string) $validated['tanggal'],
            kodeBarang: (string) $validated['kode_barang'],
            jumlah: (int) $validated['jumlah'],
            namaPemasok: (string) $validated['nama_pemasok'],
            noSuratJalan: (string) $validated['no_surat_jalan'],
        );

        try {
            $barangMasuk = $this->fifoInventoryService->catatBarangMasuk($data);
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('barang-masuk.index')
                ->with(
                    'danger',
                    'Transaksi gagal disimpan karena kesalahan sistem. '
                    . 'Tidak ada data maupun stok yang berubah.',
                );
        }

        return redirect()
            ->route('barang-masuk.index')
            ->with('success', sprintf(
                'Barang masuk No. %d berhasil dicatat. Stok %s bertambah %d.',
                $barangMasuk->no_transaksi_masuk,
                $data->kodeBarang,
                $data->jumlah,
            ));
    }

    public function bukti(Request $request, BarangMasuk $barangMasuk): View
    {
        $barangMasuk->loadMissing('barang');

        $pengguna = $request->user();

        return view('barang-masuk.bukti', [
            'barangMasuk' => $barangMasuk,
            'nomorBukti' => sprintf(
                'BPB-%s-%05d',
                $barangMasuk->tanggal->format('Ymd'),
                $barangMasuk->no_transaksi_masuk,
            ),
            'pengguna' => $pengguna instanceof AkunPengguna ? $pengguna : null,
        ]);
    }
}
