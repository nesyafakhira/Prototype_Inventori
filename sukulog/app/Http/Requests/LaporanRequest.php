<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class LaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $isian = [];

        foreach (['tanggal_awal', 'tanggal_akhir'] as $kolom) {
            if ($this->query->has($kolom)) {
                $nilai = $this->query($kolom);
                $isian[$kolom] = is_string($nilai) ? trim($nilai) : $nilai;
            }
        }

        if (! $this->query->has('tanggal_awal') && ! $this->query->has('tanggal_akhir')) {
            $isian['tanggal_awal'] = now()->startOfMonth()->toDateString();
            $isian['tanggal_akhir'] = now()->toDateString();
        }

        $this->merge($isian);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'tanggal_awal' => ['required', 'date_format:Y-m-d'],
            'tanggal_akhir' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_awal'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal_awal.required' => 'Tanggal awal wajib diisi.',
            'tanggal_awal.date_format' => 'Format tanggal awal tidak valid.',
            'tanggal_akhir.required' => 'Tanggal akhir wajib diisi.',
            'tanggal_akhir.date_format' => 'Format tanggal akhir tidak valid.',
            'tanggal_akhir.after_or_equal' => 'Periode tidak valid: tanggal akhir harus sama dengan atau setelah tanggal awal.',
        ];
    }
}
