<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BatchStokFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode_barang', 'no_transaksi_masuk', 'tanggal_masuk', 'jumlah_awal', 'jumlah_sisa'])]
class BatchStok extends Model
{
    /** @use HasFactory<BatchStokFactory> */
    use HasFactory;

    protected $table = 'batch_stok';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'date',
            'jumlah_awal' => 'integer',
            'jumlah_sisa' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<DataBarang, $this>
     */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(DataBarang::class, 'kode_barang', 'kode_barang');
    }

    /**
     * @return BelongsTo<BarangMasuk, $this>
     */
    public function barangMasuk(): BelongsTo
    {
        return $this->belongsTo(BarangMasuk::class, 'no_transaksi_masuk', 'no_transaksi_masuk');
    }

    /**
     * @return HasMany<PemakaianBatch, $this>
     */
    public function pemakaianBatch(): HasMany
    {
        return $this->hasMany(PemakaianBatch::class, 'batch_stok_id');
    }

    /**
     * @param  Builder<BatchStok>  $query
     * @return Builder<BatchStok>
     */
    public function scopeTersedia(Builder $query): Builder
    {
        return $query->where('jumlah_sisa', '>', 0);
    }

    /**
     * @param  Builder<BatchStok>  $query
     * @return Builder<BatchStok>
     */
    public function scopeUrutFifo(Builder $query): Builder
    {
        return $query->orderBy('tanggal_masuk')->orderBy('id');
    }
}
