<?php

namespace App\Enums;

enum TableSessionStatus: string
{
    case Open = 'open';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Meja Aktif',
            self::Closed => 'Meja Ditutup',
        };
    }
}
