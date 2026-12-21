<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\StatusStok;
use App\Exceptions\StokTidakCukupException;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\BatchStok;
use App\Models\DataBarang;
use App\Models\PemakaianBatch;
use App\Services\Dto\CatatBarangMasukData;
use App\Services\Dto\HasilBarangKeluar;
use App\Services\Dto\ProsesBarangKeluarData;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

final class FifoInventoryService
{
    public function catatBarangMasuk(CatatBarangMasukData $data): BarangMasuk
    {
        if ($data->jumlah < 1) {
            throw new InvalidArgumentException('Jumlah barang masuk harus lebih dari nol.');
        }

        return DB::transaction(function () use ($data): BarangMasuk {
            $barangMasuk = BarangMasuk::query()->create([
                'tanggal' => $data->tanggal,
                'kode_barang' => $data->kodeBarang,
                'jumlah' => $data->jumlah,
                'nama_pemasok' => $data->namaPemasok,
                'no_surat_jalan' => $data->noSuratJalan,
            ]);

            BatchStok::query()->create([
                'kode_barang' => $data->kodeBarang,
                'no_transaksi_masuk' => $barangMasuk->no_transaksi_masuk,
                'tanggal_masuk' => $data->tanggal,
                'jumlah_awal' => $data->jumlah,
                'jumlah_sisa' => $data->jumlah,
            ]);

            $barang = DataBarang::query()
                ->whereKey($data->kodeBarang)
                ->lockForUpdate()
                ->firstOrFail();

            $barang->jumlah_stok = $barang->jumlah_stok + $data->jumlah;
            $barang->save();

            return $barangMasuk;
        });
    }

    public function prosesBarangKeluar(ProsesBarangKeluarData $data): HasilBarangKeluar
    {
        if ($data->jumlah < 1) {
            throw new InvalidArgumentException('Jumlah barang keluar harus lebih dari nol.');
        }

        return DB::transaction(function () use ($data): HasilBarangKeluar {
            $barang = DataBarang::query()
                ->whereKey($data->kodeBarang)
                ->lockForUpdate()
                ->firstOrFail();

            if ($data->jumlah > $barang->jumlah_stok) {
                throw new StokTidakCukupException($barang->jumlah_stok, $data->jumlah);
            }

            $barangKeluar = BarangKeluar::query()->create([
                'tanggal' => $data->tanggal,
                'kode_barang' => $data->kodeBarang,
                'jumlah' => $data->jumlah,
                'nama_peminta' => $data->namaPeminta,
            ]);

            $sisaBelumTerpenuhi = $data->jumlah;

            $daftarBatch = BatchStok::query()
                ->where('kode_barang', $data->kodeBarang)
                ->tersedia()
                ->urutFifo()
                ->lockForUpdate()
                ->get();

            foreach ($daftarBatch as $batch) {
                if ($sisaBelumTerpenuhi === 0) {
                    break;
                }

                $diambil = min($sisaBelumTerpenuhi, $batch->jumlah_sisa);

                if ($diambil <= 0) {
                    continue;
                }

                $batch->jumlah_sisa = $batch->jumlah_sisa - $diambil;
                $batch->save();

                PemakaianBatch::query()->create([
                    'no_transaksi_keluar' => $barangKeluar->no_transaksi_keluar,
                    'batch_stok_id' => $batch->id,
                    'jumlah' => $diambil,
                ]);

                $sisaBelumTerpenuhi -= $diambil;
            }

            if ($sisaBelumTerpenuhi !== 0) {
                throw new RuntimeException(sprintf(
                    'Batch stok untuk barang %s tidak mencukupi.',
                    $data->kodeBarang,
                ));
            }

            $barang->jumlah_stok = $barang->jumlah_stok - $data->jumlah;
            $barang->save();

            $sisaStok = $barang->jumlah_stok;

            return new HasilBarangKeluar(
                noTransaksi: (int) $barangKeluar->no_transaksi_keluar,
                sisaStok: $sisaStok,
                perluRestok: $barang->statusStok() !== StatusStok::Aman,
            );
        });
    }
}
