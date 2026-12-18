<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Kasir = 'kasir';
    case Kitchen = 'kitchen';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Kasir => 'Kasir',
            self::Kitchen => 'Dapur',
        };
    }

    public function canAccessPanel(string $panelId): bool
    {
        return match ($panelId) {
            'admin' => $this === self::Admin,
            'kasir' => $this === self::Kasir,
            'kitchen' => $this === self::Kitchen,
            default => false,
        };
    }
}
