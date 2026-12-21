<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BarangMasukFactory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * «entity» D2 Barang Masuk.
 *
 * @property int $no_transaksi_masuk
 * @property Carbon $tanggal
 * @property string $kode_barang
 * @property int $jumlah
 * @property string $nama_pemasok
 * @property string $no_surat_jalan
 */
#[Fillable(['tanggal', 'kode_barang', 'jumlah', 'nama_pemasok', 'no_surat_jalan'])]
class BarangMasuk extends Model
{
    /** @use HasFactory<BarangMasukFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $table = 'barang_masuk';

    protected $primaryKey = 'no_transaksi_masuk';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['tanggal' => 'date:Y-m-d', 'jumlah' => 'integer'];
    }

    /** @param  array<string, string>  $data */
    public function simpanTransaksi(array $data): int
    {
        return static::query()
            ->create(Arr::only($data, ['tanggal', 'kode_barang', 'jumlah', 'nama_pemasok', 'no_surat_jalan']))
            ->no_transaksi_masuk;
    }

    public function ambilTransaksi(int $noTransaksi): ?self
    {
        return static::query()->with(['barang', 'batchStok'])->find($noTransaksi);
    }

    /** @return Collection<int, self> */
    public function rekapBarangMasuk(string $tglAwal, string $tglAkhir): Collection
    {
        return static::query()
            ->with(['barang', 'batchStok'])
            ->whereBetween('tanggal', [$tglAwal, $tglAkhir])
            ->orderBy('tanggal')
            ->orderBy('no_transaksi_masuk')
            ->get();
    }

    /** @return LengthAwarePaginator<int, self> */
    public function ambilRiwayat(): LengthAwarePaginator
    {
        return static::query()
            ->with(['barang', 'batchStok'])
            ->orderByDesc('tanggal')
            ->orderByDesc('no_transaksi_masuk')
            ->paginate(10);
    }

    public function nomorBukti(): string
    {
        return sprintf('BPB-%s-%05d', $this->tanggal->format('Ymd'), $this->no_transaksi_masuk);
    }

    /** @return BelongsTo<DataBarang, $this> */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(DataBarang::class, 'kode_barang', 'kode_barang');
    }

    /** @return HasOne<BatchStok, $this> */
    public function batchStok(): HasOne
    {
        return $this->hasOne(BatchStok::class, 'no_transaksi_masuk', 'no_transaksi_masuk');
    }
}
