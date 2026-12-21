<?php

declare(strict_types=1);

use App\Boundaries\FormKeluar;
use App\Boundaries\FormMasuk;
use App\Boundaries\HalamanLaporan;
use App\Boundaries\HalamanLogin;
use App\Boundaries\HalamanStok;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
 * Aktor hanya berhubungan dengan boundary. Karena itu setiap route menuju operasi
 * boundary, yang kemudian meneruskannya ke control sesuai Sequence Diagram.
 */

Route::get('/', static fn (Request $permintaan): RedirectResponse => redirect()->route(
    $permintaan->user()?->peran->berandaRoute() ?? 'login',
));

// UC-05 Login
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [HalamanLogin::class, 'bukaHalamanLogin'])->name('login');
    Route::post('/login', [HalamanLogin::class, 'login'])->middleware('throttle:login')->name('login.kirim');
});
Route::post('/logout', [HalamanLogin::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'peran:admin_gudang'])->group(function (): void {
    // UC-03 Pantau Stok (+ UC-06)
    Route::get('/stok', [HalamanStok::class, 'bukaHalamanStok'])->name('stok.index');
    Route::get('/stok/cari', [HalamanStok::class, 'pantauStok'])->name('stok.cari');

    // UC-01 Kelola Barang Masuk
    Route::get('/barang-masuk', [FormMasuk::class, 'bukaFormMasuk'])->name('barang-masuk.index');
    Route::post('/barang-masuk', [FormMasuk::class, 'isiForm'])->name('barang-masuk.simpan');
    Route::get('/barang-masuk/{noTransaksi}/bukti', [FormMasuk::class, 'bukaBPB'])->name('barang-masuk.bukti');
    Route::get('/barang-masuk/{noTransaksi}/bukti/cetak', [FormMasuk::class, 'cetakBPB'])->name('barang-masuk.cetak');
});

Route::middleware(['auth', 'peran:bagian_penjualan'])->group(function (): void {
    // UC-02 Kelola Barang Keluar (+ UC-06)
    Route::get('/barang-keluar', [FormKeluar::class, 'bukaFormKeluar'])->name('barang-keluar.index');
    Route::post('/barang-keluar', [FormKeluar::class, 'ajukanPermintaan'])->name('barang-keluar.ajukan');
});

Route::middleware(['auth', 'peran:kepala_gudang'])->group(function (): void {
    // UC-04 Buat Laporan Stok dan Mutasi (+ UC-06)
    Route::get('/laporan', [HalamanLaporan::class, 'bukaHalamanLaporan'])->name('laporan.index');
    Route::get('/laporan/hasil', [HalamanLaporan::class, 'mintaLaporan'])->name('laporan.hasil');
    Route::get('/laporan/cetak', [HalamanLaporan::class, 'cetakLaporan'])->name('laporan.cetak');
});
