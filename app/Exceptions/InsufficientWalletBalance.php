<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientWalletBalance extends RuntimeException
{
    public static function forAmount(float $amountKwh, float $balanceKwh): self
    {
        return new self(sprintf(
            'Saldo kWh tidak cukup: butuh %.4f kWh, tersedia %.4f kWh.',
            $amountKwh,
            $balanceKwh,
        ));
    }
}
