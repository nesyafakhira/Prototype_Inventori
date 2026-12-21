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
        Schema::create('pemakaian_batch', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('no_transaksi_keluar');
            $table->unsignedBigInteger('batch_stok_id');
            $table->integer('jumlah');
            $table->timestamps();

            $table->foreign('no_transaksi_keluar')
                ->references('no_transaksi_keluar')
                ->on('barang_keluar')
                ->restrictOnUpdate()
                ->restrictOnDelete();
            $table->foreign('batch_stok_id')
                ->references('id')
                ->on('batch_stok')
                ->restrictOnUpdate()
                ->restrictOnDelete();
            $table->unique(['no_transaksi_keluar', 'batch_stok_id'], 'uq_pemakaian_batch_transaksi_batch');
        });

        DB::statement(
            'ALTER TABLE `pemakaian_batch` ADD CONSTRAINT `chk_pemakaian_batch_jumlah` CHECK (`jumlah` > 0)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('pemakaian_batch');
    }
};
