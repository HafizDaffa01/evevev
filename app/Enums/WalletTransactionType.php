<?php

namespace App\Enums;

enum WalletTransactionType: string
{
    case Topup = 'topup';
    case Deduction = 'deduction';
    case Refund = 'refund';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Topup => 'Top Up',
            self::Deduction => 'Pemakaian Charging',
            self::Refund => 'Pengembalian Dana',
            self::Adjustment => 'Penyesuaian',
        };
    }

    public function increasesBalance(): bool
    {
        return $this !== self::Deduction;
    }
}
