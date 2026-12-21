<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class StokTidakCukupException extends RuntimeException
{
    public function __construct(
        public readonly int $stokTersedia,
        public readonly int $jumlahDiminta,
        ?string $pesan = null,
    ) {
        parent::__construct(
            $pesan ?? sprintf(
                'Stok tidak cukup. Diminta %d, stok tersedia %d.',
                $jumlahDiminta,
                $stokTersedia,
            ),
        );
    }
}
