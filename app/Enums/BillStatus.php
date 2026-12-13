<?php

namespace App\Enums;

enum BillStatus: string
{
    case Requested = 'requested';
    case Paid = 'paid';
    case Void = 'void';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Menunggu Pembayaran',
            self::Paid => 'Lunas',
            self::Void => 'Dibatalkan',
        };
    }
}
