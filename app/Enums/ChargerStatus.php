<?php

namespace App\Enums;

enum ChargerStatus: string
{
    case Available = 'available';
    case Charging = 'charging';
    case Offline = 'offline';
    case Maintenance = 'maintenance';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Tersedia',
            self::Charging => 'Sedang Digunakan',
            self::Offline => 'Offline',
            self::Maintenance => 'Perawatan',
        };
    }

    public function isAvailable(): bool
    {
        return $this === self::Available;
    }
}
