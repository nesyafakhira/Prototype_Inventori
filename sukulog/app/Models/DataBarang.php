<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StatusStok;
use Database\Factories\DataBarangFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode_barang', 'nama_barang', 'kategori', 'satuan', 'jumlah_stok', 'stok_minimum'])]
class DataBarang extends Model
{
    /** @use HasFactory<DataBarangFactory> */
    use HasFactory;

    protected $table = 'data_barang';

    protected $primaryKey = 'kode_barang';

    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah_stok' => 'integer',
            'stok_minimum' => 'integer',
        ];
    }

    /**
     * @return HasMany<BarangMasuk, $this>
     */
    public function barangMasuk(): HasMany
    {
        return $this->hasMany(BarangMasuk::class, 'kode_barang', 'kode_barang');
    }

    /**
     * @return HasMany<BarangKeluar, $this>
     */
    public function barangKeluar(): HasMany
    {
        return $this->hasMany(BarangKeluar::class, 'kode_barang', 'kode_barang');
    }

    /**
     * @return HasMany<BatchStok, $this>
     */
    public function batchStok(): HasMany
    {
        return $this->hasMany(BatchStok::class, 'kode_barang', 'kode_barang');
    }

    public function statusStok(): StatusStok
    {
        return StatusStok::dari($this->jumlah_stok, $this->stok_minimum);
    }

    public function kekuranganStok(): int
    {
        return max(0, $this->stok_minimum - $this->jumlah_stok);
    }

    /**
     * @param  Builder<DataBarang>  $query
     * @return Builder<DataBarang>
     */
    public function scopeCari(Builder $query, ?string $kataKunci): Builder
    {
        if ($kataKunci === null || trim($kataKunci) === '') {
            return $query;
        }

        $pola = '%' . trim($kataKunci) . '%';

        return $query->where(function (Builder $q) use ($pola): void {
            $q->where('kode_barang', 'like', $pola)
                ->orWhere('nama_barang', 'like', $pola)
                ->orWhere('kategori', 'like', $pola);
        });
    }

    /**
     * @param  Builder<DataBarang>  $query
     * @return Builder<DataBarang>
     */
    public function scopePerluRestok(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->where('jumlah_stok', 0)
                ->orWhereColumn('jumlah_stok', '<=', 'stok_minimum');
        });
    }

    /**
     * @param  Builder<DataBarang>  $query
     * @return Builder<DataBarang>
     */
    public function scopeDenganStatus(Builder $query, StatusStok $status): Builder
    {
        return match ($status) {
            StatusStok::Aman => $query->where('jumlah_stok', '>', 0)
                ->whereColumn('jumlah_stok', '>', 'stok_minimum'),
            StatusStok::PerluRestok => $query->where('jumlah_stok', '>', 0)
                ->whereColumn('jumlah_stok', '<=', 'stok_minimum'),
            StatusStok::Habis => $query->where('jumlah_stok', 0),
        };
    }
}
