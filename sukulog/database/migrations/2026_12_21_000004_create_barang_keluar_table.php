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
        Schema::create('barang_keluar', function (Blueprint $table): void {
            $table->increments('no_transaksi_keluar');
            $table->date('tanggal');
            $table->string('kode_barang', 20);
            $table->integer('jumlah');
            $table->string('nama_peminta', 100);
            $table->timestamps();

            $table->foreign('kode_barang')
                ->references('kode_barang')
                ->on('data_barang')
                ->restrictOnUpdate()
                ->restrictOnDelete();
        });

        DB::statement(
            'ALTER TABLE `barang_keluar` ADD CONSTRAINT `chk_barang_keluar_jumlah` CHECK (`jumlah` > 0)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('barang_keluar');
    }
};
