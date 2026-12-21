<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BarangMasukFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tanggal', 'kode_barang', 'jumlah', 'nama_pemasok', 'no_surat_jalan'])]
class BarangMasuk extends Model
{
    /** @use HasFactory<BarangMasukFactory> */
    use HasFactory;

    protected $table = 'barang_masuk';

    protected $primaryKey = 'no_transaksi_masuk';

    public $incrementing = true;

    protected $keyType = 'int';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jumlah' => 'integer',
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
     * @return HasMany<BatchStok, $this>
     */
    public function batchStok(): HasMany
    {
        return $this->hasMany(BatchStok::class, 'no_transaksi_masuk', 'no_transaksi_masuk');
    }
}
