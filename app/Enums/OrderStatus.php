<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Confirmed => 'Dikonfirmasi',
            self::Preparing => 'Sedang Diproses',
            self::Ready => 'Siap',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * Transisi status yang diizinkan dari status saat ini.
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed->value, self::Cancelled->value],
            self::Confirmed => [self::Preparing->value, self::Cancelled->value],
            self::Preparing => [self::Ready->value, self::Cancelled->value],
            self::Ready => [self::Completed->value, self::Cancelled->value],
            self::Completed => [],
            self::Cancelled => [],
        };
    }
}
