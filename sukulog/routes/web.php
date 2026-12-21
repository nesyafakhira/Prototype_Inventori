<?php

declare(strict_types=1);

use App\Enums\Peran;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\StokMinimumController;
use App\Models\AkunPengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request): RedirectResponse {
    $pengguna = $request->user();

    if ($pengguna instanceof AkunPengguna && $pengguna->peran instanceof Peran) {
        return redirect()->route($pengguna->peran->berandaRoute());
    }

    return redirect()->route('login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'peran:admin_gudang'])->group(function (): void {
    Route::get('/stok', [StokController::class, 'index'])->name('stok.index');
    Route::get('/stok/minimum', [StokMinimumController::class, 'index'])->name('stok.minimum');
    Route::view('/barang-masuk', 'placeholder', ['judul' => 'Barang Masuk'])->name('barang-masuk.index');
});

Route::middleware(['auth', 'peran:bagian_penjualan'])->group(function (): void {
    Route::view('/barang-keluar', 'placeholder', ['judul' => 'Permintaan Barang Keluar'])->name('barang-keluar.index');
});

Route::middleware(['auth', 'peran:kepala_gudang'])->group(function (): void {
    Route::view('/laporan', 'placeholder', ['judul' => 'Laporan Stok & Mutasi'])->name('laporan.index');
});
