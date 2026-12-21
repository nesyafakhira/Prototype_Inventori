<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\DataBarangFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;
use RuntimeException;

/**
 * «entity» D1 Data Barang.
 *
 * jumlah_stok adalah seluruh barang yang ada di gudang. stok_layak adalah bagian yang masih
 * boleh dikeluarkan, yaitu jumlah_stok dikurangi isi batch yang sudah kedaluwarsa.
 *
 * @property string $kode_barang
 * @property string $nama_barang
 * @property string $kategori
 * @property string $satuan
 * @property int $jumlah_stok
 * @property int $stok_minimum
 * @property bool $punya_kedaluwarsa
 * @property-read int $stok_kedaluwarsa
 * @property-read int $stok_layak
 */
#[Fillable(['kode_barang', 'nama_barang', 'kategori', 'satuan', 'jumlah_stok', 'stok_minimum', 'punya_kedaluwarsa'])]
class DataBarang extends Model
{
    /** @use HasFactory<DataBarangFactory> */
    use HasFactory;

    public $timestamps = false;

    public $incrementing = false;

    protected $table = 'data_barang';

    protected $primaryKey = 'kode_barang';

    protected $keyType = 'string';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'jumlah_stok' => 'integer',
            'stok_minimum' => 'integer',
            'punya_kedaluwarsa' => 'boolean',
        ];
    }

    /** @return Collection<int, self> */
    public function ambilDaftarBarang(): Collection
    {
        return $this->kueriStok()->orderBy('kode_barang')->get();
    }

    public function cekTerdaftar(string $kode): bool
    {
        return static::query()->whereKey($kode)->exists();
    }

    public function tambahStok(string $kode, int $jumlah): bool
    {
        return static::query()->whereKey($kode)->increment('jumlah_stok', $jumlah) === 1;
    }

    /** Mengunci baris barang (SELECT … FOR UPDATE) dan mengembalikan stok yang boleh dikeluarkan. */
    public function kunciStok(string $kode): int
    {
        static::query()->whereKey($kode)->lockForUpdate()->firstOrFail();

        return $this->ambilDataStok($kode)->stok_layak;
    }

    /** Mengurangi stok dan mengembalikan sisa stok yang boleh dikeluarkan. */
    public function kurangiStok(string $kode, int $jumlah): int
    {
        $barisTerubah = static::query()
            ->whereKey($kode)
            ->where('jumlah_stok', '>=', $jumlah)
            ->decrement('jumlah_stok', $jumlah);

        if ($barisTerubah !== 1) {
            throw new RuntimeException('Stok '.$kode.' gagal dikurangi.');
        }

        return $this->ambilDataStok($kode)->stok_layak;
    }

    /**
     * @param  array{cari: string, status: string}  $kriteria
     * @return Collection<int, self>
     */
    public function cariBarang(array $kriteria): Collection
    {
        $kueri = $this->kueriStok()->with('batchTersedia')->orderBy('kode_barang');

        if ($kriteria['cari'] !== '') {
            $pola = '%'.addcslashes($kriteria['cari'], '%_\\').'%';
            $kueri->whereAny(['kode_barang', 'nama_barang', 'kategori'], 'like', $pola);
        }

        match ($kriteria['status']) {
            'aman' => $this->saringStokLayak($kueri, '> stok_minimum'),
            'restok' => $this->saringStokLayak($kueri, '<= stok_minimum'),
            'habis' => $this->saringStokLayak($kueri, '= 0'),
            'kedaluwarsa' => $kueri->whereHas('batchTersedia', static fn (Builder $batch) => $batch->perluPeringatan()),
            default => null,
        };

        return $kueri->get();
    }

    public function ambilDataStok(string $kode): self
    {
        return $this->kueriStok()->whereKey($kode)->firstOrFail();
    }

    public function adaPeringatanKedaluwarsa(): bool
    {
        return $this->batchTersedia->contains(
            static fn (BatchStok $batch): bool => $batch->sudahKedaluwarsa() || $batch->segeraKedaluwarsa(),
        );
    }

    /** @return HasMany<BatchStok, $this> */
    public function batchStok(): HasMany
    {
        return $this->hasMany(BatchStok::class, 'kode_barang', 'kode_barang');
    }

    /**
     * Batch yang masih berisi, sesuai urutan keluar.
     *
     * @return HasMany<BatchStok, $this>
     */
    public function batchTersedia(): HasMany
    {
        return $this->batchStok()->where('jumlah_sisa', '>', 0)->urutKeluar();
    }

    /**
     * Jumlah isi batch kedaluwarsa, dihitung oleh kueriStok().
     *
     * @return Attribute<int, never>
     */
    protected function stokKedaluwarsa(): Attribute
    {
        return Attribute::get(static fn (mixed $nilai, array $atribut): int => array_key_exists('stok_kedaluwarsa', $atribut)
            ? (int) $nilai
            : throw new LogicException('Data stok harus dibaca melalui operasi DataBarang.'));
    }

    /** @return Attribute<int, never> */
    protected function stokLayak(): Attribute
    {
        return Attribute::get(fn (): int => $this->jumlah_stok - $this->stok_kedaluwarsa);
    }

    /** @return Builder<self> */
    private function kueriStok(): Builder
    {
        return static::query()->withSum(
            ['batchStok as stok_kedaluwarsa' => static fn (Builder $batch) => $batch->kedaluwarsa()],
            'jumlah_sisa',
        );
    }

    /**
     * Menyaring menurut stok yang boleh dikeluarkan, sama dengan yang dipakai BR-08.
     *
     * @param  Builder<self>  $kueri
     */
    private function saringStokLayak(Builder $kueri, string $syarat): void
    {
        $isiKedaluwarsa = BatchStok::query()
            ->selectRaw('COALESCE(SUM(jumlah_sisa), 0)')
            ->whereColumn('batch_stok.kode_barang', 'data_barang.kode_barang')
            ->kedaluwarsa();

        $kueri->whereRaw("jumlah_stok - ({$isiKedaluwarsa->toSql()}) {$syarat}", $isiKedaluwarsa->getBindings());
    }
}
