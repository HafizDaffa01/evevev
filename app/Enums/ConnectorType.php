<?php

namespace App\Enums;

enum ConnectorType: string
{
    case Type2 = 'type2';
    case Ccs2 = 'ccs2';
    case Chademo = 'chademo';
    case AcSocket = 'ac_socket';

    public function label(): string
    {
        return match ($this) {
            self::Type2 => 'Type 2',
            self::Ccs2 => 'CCS2',
            self::Chademo => 'CHAdeMO',
            self::AcSocket => 'Stopkontak AC',
        };
    }
}
