<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BatchStokFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * «entity» Batch stok: satu batch untuk setiap penerimaan atau saldo awal.
 *
 * Barang dapat dikeluarkan sampai dengan tanggal kedaluwarsanya; sehari setelahnya batch
 * dianggap kedaluwarsa. tanggal_kedaluwarsa bernilai null untuk barang tanpa kedaluwarsa.
 *
 * @property int $id_batch
 * @property string $kode_barang
 * @property int|null $no_transaksi_masuk
 * @property Carbon $tanggal_masuk
 * @property Carbon|null $tanggal_kedaluwarsa
 * @property int $jumlah_awal
 * @property int $jumlah_sisa
 */
#[Fillable(['kode_barang', 'no_transaksi_masuk', 'tanggal_masuk', 'tanggal_kedaluwarsa', 'jumlah_awal', 'jumlah_sisa'])]
class BatchStok extends Model
{
    /** @use HasFactory<BatchStokFactory> */
    use HasFactory;

    /** Batch diberi peringatan mulai 30 hari sebelum kedaluwarsa. */
    public const HARI_PERINGATAN = 30;

    public $timestamps = false;

    protected $table = 'batch_stok';

    protected $primaryKey = 'id_batch';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'date:Y-m-d',
            'tanggal_kedaluwarsa' => 'date:Y-m-d',
            'jumlah_awal' => 'integer',
            'jumlah_sisa' => 'integer',
        ];
    }

    /** @param  array<string, string>  $data */
    public function simpanBatch(int $noTransaksi, array $data): void
    {
        static::query()->create([
            'kode_barang' => $data['kode_barang'],
            'no_transaksi_masuk' => $noTransaksi,
            'tanggal_masuk' => $data['tanggal'],
            'tanggal_kedaluwarsa' => $data['tanggal_kedaluwarsa'] !== '' ? $data['tanggal_kedaluwarsa'] : null,
            'jumlah_awal' => $data['jumlah'],
            'jumlah_sisa' => $data['jumlah'],
        ]);
    }

    /**
     * Mengunci batch yang masih berisi dan belum kedaluwarsa, sesuai urutan keluar.
     *
     * @return Collection<int, self>
     */
    public function kunciBatchLayak(string $kode): Collection
    {
        return static::query()
            ->where('kode_barang', $kode)
            ->where('jumlah_sisa', '>', 0)
            ->layak()
            ->urutKeluar()
            ->lockForUpdate()
            ->get();
    }

    public function kurangiSisa(int $idBatch, int $jumlah): void
    {
        static::query()->whereKey($idBatch)->decrement('jumlah_sisa', $jumlah);
    }

    /** @return Collection<int, self> */
    public function ambilPeringatanKedaluwarsa(): Collection
    {
        return static::query()
            ->with('barang')
            ->where('jumlah_sisa', '>', 0)
            ->perluPeringatan()
            ->orderBy('tanggal_kedaluwarsa')
            ->orderBy('id_batch')
            ->get();
    }

    public function sudahKedaluwarsa(): bool
    {
        return $this->tanggal_kedaluwarsa !== null && $this->tanggal_kedaluwarsa->lt(today());
    }

    public function segeraKedaluwarsa(): bool
    {
        return $this->tanggal_kedaluwarsa !== null
            && $this->tanggal_kedaluwarsa->between(today(), today()->addDays(self::HARI_PERINGATAN));
    }

    /**
     * Urutan keluar: tanggal kedaluwarsa terdekat, lalu tanggal masuk terlama, lalu nomor batch.
     * Barang tanpa kedaluwarsa tidak memiliki pembeda pertama sehingga urutannya FIFO murni.
     *
     * @param  Builder<self>  $kueri
     */
    public function scopeUrutKeluar(Builder $kueri): void
    {
        $kueri->orderByRaw('tanggal_kedaluwarsa IS NULL')
            ->orderBy('tanggal_kedaluwarsa')
            ->orderBy('tanggal_masuk')
            ->orderBy('id_batch');
    }

    /** @param  Builder<self>  $kueri */
    public function scopeKedaluwarsa(Builder $kueri): void
    {
        $kueri->where('tanggal_kedaluwarsa', '<', today()->toDateString());
    }

    /** @param  Builder<self>  $kueri */
    public function scopeLayak(Builder $kueri): void
    {
        $kueri->where(static fn (Builder $syarat) => $syarat
            ->whereNull('tanggal_kedaluwarsa')
            ->orWhere('tanggal_kedaluwarsa', '>=', today()->toDateString()));
    }

    /** @param  Builder<self>  $kueri */
    public function scopePerluPeringatan(Builder $kueri): void
    {
        $kueri->where('tanggal_kedaluwarsa', '<=', today()->addDays(self::HARI_PERINGATAN)->toDateString());
    }

    /** @return BelongsTo<DataBarang, $this> */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(DataBarang::class, 'kode_barang', 'kode_barang');
    }
}
