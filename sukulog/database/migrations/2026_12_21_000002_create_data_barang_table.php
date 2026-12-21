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
        Schema::create('data_barang', function (Blueprint $table): void {
            $table->string('kode_barang', 20)->primary();
            $table->string('nama_barang', 100);
            $table->string('kategori', 50);
            $table->string('satuan', 20);
            $table->integer('jumlah_stok')->default(0);
            $table->integer('stok_minimum')->default(0);
            $table->timestamps();
        });

        DB::statement(
            'ALTER TABLE `data_barang` ADD CONSTRAINT `chk_data_barang_jumlah_stok` CHECK (`jumlah_stok` >= 0)'
        );
        DB::statement(
            'ALTER TABLE `data_barang` ADD CONSTRAINT `chk_data_barang_stok_minimum` CHECK (`stok_minimum` >= 0)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('data_barang');
    }
};
