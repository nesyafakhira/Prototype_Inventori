<?php

declare(strict_types=1);

use App\Boundaries\FormKeluar;
use App\Boundaries\FormMasuk;
use App\Models\AkunPengguna;
use App\Models\BatchStok;
use App\Models\DataBarang;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Concurrency;

/*
 * Setiap permintaan berjalan pada proses PHP dan koneksi basis data tersendiri, lalu menunggu
 * waktu mulai yang sama. Dengan begitu penguncian baris diuji pada kondisi sebenarnya.
 */
uses(DatabaseMigrations::class);

beforeEach(fn () => $this->seed());

/**
 * @param  class-string  $formulir
 * @param  array<string, string>  $data
 * @return list<string> pesan yang diterima setiap pengguna
 */
function kirimBersamaan(int $banyak, string $username, string $formulir, string $operasi, array $data): array
{
    $mulai = microtime(true) + 3;

    return Concurrency::run(array_fill(0, $banyak, static function () use ($mulai, $username, $formulir, $operasi, $data): string {
        Auth::setUser(AkunPengguna::query()->where('username', $username)->sole());
        usleep((int) max(0, ($mulai - microtime(true)) * 1_000_000));
        app($formulir)->{$operasi}($data);

        return (string) (session('success') ?? session('warning') ?? session('danger'));
    }));
}

function banyakPesan(array $daftarPesan, string $awalan): int
{
    return count(array_filter($daftarPesan, static fn (string $pesan): bool => str_starts_with($pesan, $awalan)));
}

it('T-26 lima permintaan keluar bersamaan tidak pernah melebihi stok', function (): void {
    $pesan = kirimBersamaan(5, 'penjualan', FormKeluar::class, 'ajukanPermintaan', isianKeluar(['kode_barang' => 'TRM-001', 'jumlah' => '5']));

    expect(banyakPesan($pesan, 'Disetujui'))->toBe(2)
        ->and(banyakPesan($pesan, 'Ditolak: stok tidak cukup'))->toBe(3)
        ->and(stok('TRM-001'))->toBe(2)
        ->and(sisaBatch('TRM-001'))->toBe([2])
        ->and(jumlahD3())->toBe(2);
});

it('T-55 lima penerimaan bersamaan untuk barang yang sama semuanya tersimpan', function (): void {
    $pesan = kirimBersamaan(5, 'admin', FormMasuk::class, 'isiForm', isianMasuk(['jumlah' => '1']));

    expect(banyakPesan($pesan, 'Barang masuk No.'))->toBe(5)
        ->and(jumlahD2())->toBe(5)
        ->and(stok('FLT-001'))->toBe(30)
        ->and(DataBarang::query()->find('FLT-001')->jumlah_stok)->toBe((int) BatchStok::query()->where('kode_barang', 'FLT-001')->sum('jumlah_sisa'));
});
