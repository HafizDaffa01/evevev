<?php

namespace App\Actions\Charging;

use App\Enums\PaymentStatus;
use App\Enums\WalletTransactionType;
use App\Exceptions\InsufficientWalletBalance;
use App\Models\ChargingSession;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SettleChargingSession
{
    /**
     * Pay a finished, unpaid session from the driver's wallet.
     *
     * @throws ValidationException
     * @throws InsufficientWalletBalance
     */
    public function handle(ChargingSession $session): ChargingSession
    {
        return DB::transaction(function () use ($session): ChargingSession {
            $locked = ChargingSession::query()
                ->whereKey($session->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->state->isFinished()) {
                throw ValidationException::withMessages([
                    'session' => 'Sesi masih berjalan. Hentikan pengisian dulu.',
                ]);
            }

            if ($locked->payment_status === PaymentStatus::Paid) {
                throw ValidationException::withMessages([
                    'session' => 'Sesi ini sudah dibayar.',
                ]);
            }

            $requiredTokens = $locked->requiredTokens();

            Wallet::forUser($locked->user)->debit(
                $requiredTokens,
                WalletTransactionType::Deduction,
                $locked->reference,
                'Pelunasan SPKLU '.$locked->reference,
            );

            $locked->forceFill([
                'payment_status' => PaymentStatus::Paid,
                'tokens_deducted' => $requiredTokens,
            ])->save();

            return $locked->refresh();
        });
    }
}
