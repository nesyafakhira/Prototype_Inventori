<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BarangKeluarFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tanggal', 'kode_barang', 'jumlah', 'nama_peminta'])]
class BarangKeluar extends Model
{
    /** @use HasFactory<BarangKeluarFactory> */
    use HasFactory;

    protected $table = 'barang_keluar';

    protected $primaryKey = 'no_transaksi_keluar';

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
     * @return HasMany<PemakaianBatch, $this>
     */
    public function pemakaianBatch(): HasMany
    {
        return $this->hasMany(PemakaianBatch::class, 'no_transaksi_keluar', 'no_transaksi_keluar');
    }
}
