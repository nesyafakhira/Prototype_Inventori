<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreBarangKeluarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['tanggal', 'kode_barang', 'jumlah'] as $kolom) {
            $nilai = $this->input($kolom);

            if (is_string($nilai)) {
                $this->merge([$kolom => trim($nilai)]);
            }
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'kode_barang' => ['required', 'string', 'exists:data_barang,kode_barang'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:2147483647'],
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
            'kode_barang.required' => 'Pilih barang yang diminta.',
            'kode_barang.string' => 'Kode barang harus berupa teks.',
            'kode_barang.exists' => 'Barang tidak terdaftar di data barang.',
            'jumlah.required' => 'Jumlah wajib diisi.',
            'jumlah.integer' => 'Jumlah harus berupa bilangan bulat.',
            'jumlah.min' => 'Jumlah harus lebih dari nol.',
            'jumlah.max' => 'Jumlah terlalu besar.',
        ];
    }
}
