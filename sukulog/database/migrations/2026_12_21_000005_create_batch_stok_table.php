<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batch_stok', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_barang', 20);
            $table->unsignedInteger('no_transaksi_masuk')->nullable();
            $table->date('tanggal_masuk');
            $table->integer('jumlah_awal');
            $table->integer('jumlah_sisa');
            $table->timestamps();

            $table->foreign('kode_barang')
                ->references('kode_barang')
                ->on('data_barang')
                ->restrictOnUpdate()
                ->restrictOnDelete();
            $table->foreign('no_transaksi_masuk')
                ->references('no_transaksi_masuk')
                ->on('barang_masuk')
                ->restrictOnUpdate()
                ->restrictOnDelete();
            $table->index(['kode_barang', 'tanggal_masuk', 'id'], 'idx_batch_stok_fifo');
        });

        DB::statement(
            'ALTER TABLE `batch_stok` ADD CONSTRAINT `chk_batch_stok_jumlah_awal` CHECK (`jumlah_awal` > 0)'
        );
        DB::statement(
            'ALTER TABLE `batch_stok` ADD CONSTRAINT `chk_batch_stok_jumlah_sisa` '
            . 'CHECK (`jumlah_sisa` >= 0 AND `jumlah_sisa` <= `jumlah_awal`)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_stok');
    }
};
