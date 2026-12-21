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
        Schema::create('barang_masuk', function (Blueprint $table): void {
            $table->increments('no_transaksi_masuk');
            $table->date('tanggal');
            $table->string('kode_barang', 20);
            $table->integer('jumlah');
            $table->string('nama_pemasok', 100);
            $table->string('no_surat_jalan', 50);
            $table->timestamps();

            $table->foreign('kode_barang')
                ->references('kode_barang')
                ->on('data_barang')
                ->restrictOnUpdate()
                ->restrictOnDelete();
        });

        DB::statement(
            'ALTER TABLE `barang_masuk` ADD CONSTRAINT `chk_barang_masuk_jumlah` CHECK (`jumlah` > 0)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('barang_masuk');
    }
};
