<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Peran;
use Database\Factories\AkunPenggunaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;

/**
 * «entity» Akun pengguna (tabel pengguna).
 *
 * @property int $id_pengguna
 * @property string $username
 * @property string $nama_lengkap
 * @property string $password_hash
 * @property Peran $peran
 * @property int $gagal_login
 * @property Carbon|null $terkunci_sampai
 */
#[Fillable(['username', 'nama_lengkap', 'password_hash', 'peran', 'gagal_login', 'terkunci_sampai'])]
#[Hidden(['password_hash'])]
class AkunPengguna extends Authenticatable
{
    /** @use HasFactory<AkunPenggunaFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $table = 'pengguna';

    protected $primaryKey = 'id_pengguna';

    protected $authPasswordName = 'password_hash';

    /** Fitur "ingat saya" tidak dipakai, sehingga tabel tidak memiliki kolom remember_token. */
    protected $rememberTokenName = '';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'password_hash' => 'hashed',
            'peran' => Peran::class,
            'gagal_login' => 'integer',
            'terkunci_sampai' => 'datetime',
        ];
    }

    public function cariAkun(string $username): ?self
    {
        return static::query()->where('username', $username)->first();
    }

    public function resetPercobaanGagal(int $idPengguna): void
    {
        static::query()->whereKey($idPengguna)->update(['gagal_login' => 0, 'terkunci_sampai' => null]);
    }

    /** Menambah hitungan gagal dan mengembalikan jumlah gagal terbaru. */
    public function tambahPercobaanGagal(int $idPengguna): int
    {
        static::query()->whereKey($idPengguna)->increment('gagal_login');

        return (int) static::query()->whereKey($idPengguna)->value('gagal_login');
    }

    /** Mengunci akun selama $durasi menit; hitungan gagal dimulai lagi dari nol. */
    public function kunciAkun(int $idPengguna, int $durasi): void
    {
        static::query()->whereKey($idPengguna)->update([
            'gagal_login' => 0,
            'terkunci_sampai' => now()->addMinutes($durasi),
        ]);
    }
}
