<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\HasilPemeriksaan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreBarangMasukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach ([
            'tanggal',
            'kode_barang',
            'jumlah',
            'nama_pemasok',
            'no_surat_jalan',
            'hasil_pemeriksaan',
        ] as $kolom) {
            $nilai = $this->input($kolom);

            if (is_string($nilai)) {
                $this->merge([$kolom => trim($nilai)]);
            }
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'kode_barang' => ['required', 'string', 'exists:data_barang,kode_barang'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'nama_pemasok' => ['required', 'string', 'max:100'],
            'no_surat_jalan' => ['required', 'string', 'max:50'],
            'hasil_pemeriksaan' => ['required', Rule::enum(HasilPemeriksaan::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.date_format' => 'Format tanggal tidak valid.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh melebihi hari ini.',
            'kode_barang.required' => 'Pilih barang yang diterima.',
            'kode_barang.string' => 'Kode barang harus berupa teks.',
            'kode_barang.exists' => 'Barang tidak terdaftar di data barang.',
            'jumlah.required' => 'Jumlah wajib diisi.',
            'jumlah.integer' => 'Jumlah harus berupa bilangan bulat.',
            'jumlah.min' => 'Jumlah harus lebih dari nol.',
            'jumlah.max' => 'Jumlah terlalu besar.',
            'nama_pemasok.required' => 'Nama pemasok wajib diisi.',
            'nama_pemasok.string' => 'Nama pemasok harus berupa teks.',
            'nama_pemasok.max' => 'Nama pemasok maksimal 100 karakter.',
            'no_surat_jalan.required' => 'Nomor surat jalan wajib diisi.',
            'no_surat_jalan.string' => 'Nomor surat jalan harus berupa teks.',
            'no_surat_jalan.max' => 'Nomor surat jalan maksimal 50 karakter.',
            'hasil_pemeriksaan.required' => 'Pilih hasil pemeriksaan fisik barang.',
            'hasil_pemeriksaan.enum' => 'Pilih hasil pemeriksaan fisik barang.',
        ];
    }
}
