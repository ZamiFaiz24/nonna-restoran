<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
    case Completed = 'completed';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Persetujuan',
            self::Confirmed => 'Disetujui',
            self::Cancelled => 'Dibatalkan',
            self::Completed => 'Selesai',
            self::NoShow => 'Tidak Datang',
        };
    }
}
