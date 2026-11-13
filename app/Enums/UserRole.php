<?php

namespace App\Enums;

enum UserRole: string
{
    case User = 'user';
    case Owner = 'owner';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::User => 'Pengguna',
            self::Owner => 'Pemilik Stasiun',
            self::Admin => 'Admin',
        };
    }
}
