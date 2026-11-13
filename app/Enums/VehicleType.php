<?php

namespace App\Enums;

enum VehicleType: string
{
    case Car = 'mobil';
    case Motorcycle = 'motor';

    public function label(): string
    {
        return match ($this) {
            self::Car => 'Mobil Listrik',
            self::Motorcycle => 'Motor Listrik',
        };
    }
}
