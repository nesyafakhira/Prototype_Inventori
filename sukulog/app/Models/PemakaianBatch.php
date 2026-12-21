<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PemakaianBatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['no_transaksi_keluar', 'batch_stok_id', 'jumlah'])]
class PemakaianBatch extends Model
{
    /** @use HasFactory<PemakaianBatchFactory> */
    use HasFactory;

    protected $table = 'pemakaian_batch';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<BarangKeluar, $this>
     */
    public function barangKeluar(): BelongsTo
    {
        return $this->belongsTo(BarangKeluar::class, 'no_transaksi_keluar', 'no_transaksi_keluar');
    }

    /**
     * @return BelongsTo<BatchStok, $this>
     */
    public function batchStok(): BelongsTo
    {
        return $this->belongsTo(BatchStok::class, 'batch_stok_id');
    }
}
