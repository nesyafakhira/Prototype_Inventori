<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BarangKeluarFactory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * «entity» D3 Barang Keluar.
 *
 * @property int $no_transaksi_keluar
 * @property Carbon $tanggal
 * @property string $kode_barang
 * @property int $jumlah
 * @property string $nama_peminta
 */
#[Fillable(['tanggal', 'kode_barang', 'jumlah', 'nama_peminta'])]
class BarangKeluar extends Model
{
    /** @use HasFactory<BarangKeluarFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $table = 'barang_keluar';

    protected $primaryKey = 'no_transaksi_keluar';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['tanggal' => 'date:Y-m-d', 'jumlah' => 'integer'];
    }

    /** @param  array<string, string>  $data */
    public function simpanTransaksi(array $data): int
    {
        return static::query()
            ->create(Arr::only($data, ['tanggal', 'kode_barang', 'jumlah', 'nama_peminta']))
            ->no_transaksi_keluar;
    }

    /** @return Collection<int, self> */
    public function rekapBarangKeluar(string $tglAwal, string $tglAkhir): Collection
    {
        return static::query()
            ->with(['barang', 'pemakaianBatch.batchStok'])
            ->whereBetween('tanggal', [$tglAwal, $tglAkhir])
            ->orderBy('tanggal')
            ->orderBy('no_transaksi_keluar')
            ->get();
    }

    /** @return LengthAwarePaginator<int, self> */
    public function ambilRiwayat(): LengthAwarePaginator
    {
        return static::query()
            ->with(['barang', 'pemakaianBatch.batchStok'])
            ->orderByDesc('tanggal')
            ->orderByDesc('no_transaksi_keluar')
            ->paginate(10);
    }

    /** @return BelongsTo<DataBarang, $this> */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(DataBarang::class, 'kode_barang', 'kode_barang');
    }

    /** @return HasMany<PemakaianBatch, $this> */
    public function pemakaianBatch(): HasMany
    {
        return $this->hasMany(PemakaianBatch::class, 'no_transaksi_keluar', 'no_transaksi_keluar')
            ->orderBy('id_pemakaian');
    }
}
