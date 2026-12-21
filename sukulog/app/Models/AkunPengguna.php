<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Peran;
use Database\Factories\AkunPenggunaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Fillable(['username', 'nama_lengkap', 'password', 'peran', 'gagal_login', 'terkunci_sampai'])]
#[Hidden(['password'])]
class AkunPengguna extends Authenticatable
{
    /** @use HasFactory<AkunPenggunaFactory> */
    use HasFactory;

    protected $table = 'akun_pengguna';

    protected $primaryKey = 'id_pengguna';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'peran' => Peran::class,
            'gagal_login' => 'integer',
            'terkunci_sampai' => 'datetime',
        ];
    }
}
