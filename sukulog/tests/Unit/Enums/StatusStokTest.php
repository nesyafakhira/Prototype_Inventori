<?php

declare(strict_types=1);

use App\Enums\StatusStok;

it('memprioritaskan status Habis saat stok nol', function (): void {
    expect(StatusStok::dari(0, 0))->toBe(StatusStok::Habis)
        ->and(StatusStok::dari(0, 10))->toBe(StatusStok::Habis);
});

it('mengembalikan Perlu Restok saat stok lebih dari nol dan tidak melebihi minimum', function (): void {
    expect(StatusStok::dari(1, 10))->toBe(StatusStok::PerluRestok)
        ->and(StatusStok::dari(10, 10))->toBe(StatusStok::PerluRestok);
});

it('mengembalikan Aman saat stok di atas minimum', function (): void {
    expect(StatusStok::dari(11, 10))->toBe(StatusStok::Aman)
        ->and(StatusStok::dari(5, 0))->toBe(StatusStok::Aman);
});

it('memberi label dan kelas badge yang tepat', function (): void {
    expect(StatusStok::Aman->label())->toBe('Aman')
        ->and(StatusStok::Aman->badgeClass())->toBe('success')
        ->and(StatusStok::PerluRestok->label())->toBe('Perlu Restok')
        ->and(StatusStok::PerluRestok->badgeClass())->toBe('warning')
        ->and(StatusStok::Habis->label())->toBe('Habis')
        ->and(StatusStok::Habis->badgeClass())->toBe('danger');
});
