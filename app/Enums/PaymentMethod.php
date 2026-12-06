<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Card = 'card';
    case Qris = 'qris';
    case Gateway = 'gateway';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Tunai',
            self::Card => 'Kartu Kredit/Debit',
            self::Qris => 'QRIS',
            self::Gateway => 'Pembayaran Online',
        };
    }
}
