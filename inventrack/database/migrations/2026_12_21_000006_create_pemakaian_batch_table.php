<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** D5 Pemakaian Batch: batch mana saja yang dipakai satu transaksi barang keluar. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemakaian_batch', function (Blueprint $table): void {
            $table->increments('id_pemakaian');
            $table->unsignedInteger('no_transaksi_keluar');
            $table->unsignedInteger('id_batch');
            $table->integer('jumlah');

            $table->unique(['no_transaksi_keluar', 'id_batch'], 'uq_pemakaian_batch');
            $table->foreign('no_transaksi_keluar', 'fk_pemakaian_batch_barang_keluar')
                ->references('no_transaksi_keluar')->on('barang_keluar')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign('id_batch', 'fk_pemakaian_batch_batch_stok')
                ->references('id_batch')->on('batch_stok')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        DB::statement('ALTER TABLE pemakaian_batch ADD CONSTRAINT chk_pemakaian_batch_jumlah CHECK (jumlah > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('pemakaian_batch');
    }
};
