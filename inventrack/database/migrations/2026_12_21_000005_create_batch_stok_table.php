<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** D4 Batch Stok: dasar pengeluaran FIFO dan pemantauan kedaluwarsa. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batch_stok', function (Blueprint $table): void {
            $table->increments('id_batch');
            $table->string('kode_barang', 20);
            $table->unsignedInteger('no_transaksi_masuk')->nullable()->unique('uq_batch_stok_transaksi_masuk');
            $table->date('tanggal_masuk');
            $table->date('tanggal_kedaluwarsa')->nullable();
            $table->integer('jumlah_awal');
            $table->integer('jumlah_sisa');

            $table->index(['kode_barang', 'tanggal_kedaluwarsa', 'tanggal_masuk', 'id_batch'], 'idx_batch_stok_urut_keluar');
            $table->foreign('kode_barang', 'fk_batch_stok_data_barang')
                ->references('kode_barang')->on('data_barang')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign('no_transaksi_masuk', 'fk_batch_stok_barang_masuk')
                ->references('no_transaksi_masuk')->on('barang_masuk')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        DB::statement('ALTER TABLE batch_stok ADD CONSTRAINT chk_batch_stok_jumlah_awal CHECK (jumlah_awal > 0)');
        DB::statement('ALTER TABLE batch_stok ADD CONSTRAINT chk_batch_stok_jumlah_sisa CHECK (jumlah_sisa BETWEEN 0 AND jumlah_awal)');
        DB::statement('ALTER TABLE batch_stok ADD CONSTRAINT chk_batch_stok_kedaluwarsa CHECK (tanggal_kedaluwarsa IS NULL OR tanggal_kedaluwarsa > tanggal_masuk)');
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_stok');
    }
};
