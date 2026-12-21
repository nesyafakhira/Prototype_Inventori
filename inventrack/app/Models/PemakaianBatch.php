<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * «entity» Batch yang dipakai oleh satu transaksi barang keluar.
 *
 * @property int $id_pemakaian
 * @property int $no_transaksi_keluar
 * @property int $id_batch
 * @property int $jumlah
 */
#[Fillable(['no_transaksi_keluar', 'id_batch', 'jumlah'])]
class PemakaianBatch extends Model
{
    public $timestamps = false;

    protected $table = 'pemakaian_batch';

    protected $primaryKey = 'id_pemakaian';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['jumlah' => 'integer'];
    }

    public function simpanPemakaian(int $noTransaksi, int $idBatch, int $jumlah): void
    {
        static::query()->create([
            'no_transaksi_keluar' => $noTransaksi,
            'id_batch' => $idBatch,
            'jumlah' => $jumlah,
        ]);
    }

    /** @return BelongsTo<BatchStok, $this> */
    public function batchStok(): BelongsTo
    {
        return $this->belongsTo(BatchStok::class, 'id_batch', 'id_batch');
    }
}
