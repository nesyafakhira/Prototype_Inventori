<?php

declare(strict_types=1);

use App\Enums\HasilPemeriksaan;

it('menyimpan nilai string hasil pemeriksaan yang benar', function (): void {
    expect(HasilPemeriksaan::Sesuai->value)->toBe('sesuai')
        ->and(HasilPemeriksaan::TidakSesuai->value)->toBe('tidak_sesuai');
});

it('memberi label hasil pemeriksaan', function (): void {
    expect(HasilPemeriksaan::Sesuai->label())->toBe('Sesuai')
        ->and(HasilPemeriksaan::TidakSesuai->label())->toBe('Tidak Sesuai');
});

it('hanya mengizinkan penyimpanan saat hasil sesuai', function (): void {
    expect(HasilPemeriksaan::Sesuai->bolehDisimpan())->toBeTrue()
        ->and(HasilPemeriksaan::TidakSesuai->bolehDisimpan())->toBeFalse();
});
