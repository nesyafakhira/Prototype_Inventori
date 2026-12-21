<?php

declare(strict_types=1);

use App\Enums\Peran;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tabel pendukung UC-05 Login. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengguna', function (Blueprint $table): void {
            $table->increments('id_pengguna');
            $table->string('username', 50)->unique('uq_pengguna_username');
            $table->string('nama_lengkap', 100);
            $table->string('password_hash');
            $table->enum('peran', array_column(Peran::cases(), 'value'));
            $table->unsignedTinyInteger('gagal_login')->default(0);
            $table->dateTime('terkunci_sampai')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengguna');
    }
};
