<?php

declare(strict_types=1);

namespace App\Enums;

enum StatusLogin: string
{
    case Berhasil = 'berhasil';
    case Gagal = 'gagal';
    case Terkunci = 'terkunci';
}
