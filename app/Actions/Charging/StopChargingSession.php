<?php

namespace App\Actions\Charging;

use App\Enums\ChargerStatus;
use App\Enums\PaymentStatus;
use App\Enums\SessionState;
use App\Enums\WalletTransactionType;
use App\Exceptions\InsufficientWalletBalance;
use App\Models\ChargingSession;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StopChargingSession
{
    /**
     * Finalize a running session, release the charger, and try to settle the bill.
     *
     * The whole operation runs in one locked transaction so a double click or a
     * second tab cannot finalize (and debit) the same session twice.
     *
     * @throws ValidationException
     */
    public function handle(ChargingSession $session): ChargingSession
    {
        return DB::transaction(function () use ($session): ChargingSession {
            $locked = ChargingSession::query()
                ->whereKey($session->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isRunning()) {
                throw ValidationException::withMessages([
                    'session' => 'Sesi ini sudah berakhir.',
                ]);
            }

            $readings = (new EembcSimulator)->readingsFor($locked);
            $locked->applyBilling($readings->energyKwh);

            $requiredTokens = $locked->requiredTokens();
            $paid = false;

            try {
                Wallet::forUser($locked->user)->debit(
                    $requiredTokens,
                    WalletTransactionType::Deduction,
                    $locked->reference,
                    'Pemakaian SPKLU '.$locked->reference,
                );

                $paid = true;
            } catch (InsufficientWalletBalance) {
                // Leave the bill unpaid; the driver can top up and settle from the receipt.
            }

            $locked->forceFill([
                'state' => SessionState::Completed,
                'payment_status' => $paid ? PaymentStatus::Paid : PaymentStatus::Unpaid,
                'tokens_deducted' => $paid ? $requiredTokens : 0,
                'ended_at' => now(),
            ])->save();

            $charger = $locked->charger;

            if ($charger !== null && $charger->status === ChargerStatus::Charging) {
                $charger->forceFill(['status' => ChargerStatus::Available])->save();
            }

            return $locked->refresh();
        });
    }
}
