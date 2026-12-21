<?php

declare(strict_types=1);

namespace App\Boundaries;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use LogicException;

/**
 * Induk semua kelas boundary (halaman dan formulir).
 *
 * Operasi boundary dan control pada Class Diagram bernilai void karena hasil diteruskan
 * melalui pesan tampilkan…(). Kelas ini menampung tampilan tersebut lalu menyerahkannya
 * ke router Laravel sebagai respons HTTP.
 */
abstract class Boundary
{
    private View|RedirectResponse|Response|null $tampilan = null;

    /**
     * Titik masuk dari router Laravel: menjalankan operasi yang diminta aktor.
     *
     * @param  array<array-key, mixed>  $parameter
     */
    public function callAction(string $operasi, array $parameter): View|RedirectResponse|Response
    {
        $this->tampilan = null;
        $this->{$operasi}(...$this->argumen($operasi, request()));

        return $this->tampilan
            ?? throw new LogicException(sprintf('Operasi %s::%s() tidak menghasilkan tampilan.', static::class, $operasi));
    }

    /**
     * Mengubah masukan HTTP menjadi parameter operasi.
     *
     * @return list<mixed>
     */
    protected function argumen(string $operasi, Request $permintaan): array
    {
        return [];
    }

    protected function tampilkan(View|RedirectResponse|Response $tampilan): void
    {
        $this->tampilan = $tampilan;
    }

    /** Membaca satu isian sebagai teks tanpa spasi tepi; selain teks dianggap kosong. */
    protected function teks(Request $permintaan, string $kunci): string
    {
        $nilai = $permintaan->input($kunci);

        return is_scalar($nilai) ? trim((string) $nilai) : '';
    }

    /**
     * @param  list<string>  $daftarKunci
     * @return array<string, string>
     */
    protected function kumpulanTeks(Request $permintaan, array $daftarKunci): array
    {
        $data = [];

        foreach ($daftarKunci as $kunci) {
            $data[$kunci] = $this->teks($permintaan, $kunci);
        }

        return $data;
    }
}
