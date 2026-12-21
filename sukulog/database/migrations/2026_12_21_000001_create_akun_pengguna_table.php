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
        Schema::create('akun_pengguna', function (Blueprint $table): void {
            $table->id('id_pengguna');
            $table->string('username', 50)->unique();
            $table->string('nama_lengkap', 100);
            $table->string('password');
            $table->string('peran', 20);
            $table->unsignedTinyInteger('gagal_login')->default(0);
            $table->dateTime('terkunci_sampai')->nullable();
            $table->timestamps();
        });

        DB::statement(
            "ALTER TABLE `akun_pengguna` ADD CONSTRAINT `chk_akun_pengguna_peran` "
            . "CHECK (`peran` IN ('admin_gudang', 'bagian_penjualan', 'kepala_gudang'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('akun_pengguna');
    }
};
