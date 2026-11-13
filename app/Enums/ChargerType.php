<?php

namespace App\Enums;

enum ChargerType: string
{
    case AcSlow = 'ac_slow';
    case AcMedium = 'ac_medium';
    case DcFast = 'dc_fast';
    case DcUltraFast = 'dc_ultra_fast';

    public function label(): string
    {
        return match ($this) {
            self::AcSlow => 'AC Slow',
            self::AcMedium => 'AC Medium',
            self::DcFast => 'DC Fast',
            self::DcUltraFast => 'DC Ultra Fast',
        };
    }

    public function isDirectCurrent(): bool
    {
        return match ($this) {
            self::DcFast, self::DcUltraFast => true,
            self::AcSlow, self::AcMedium => false,
        };
    }
}
