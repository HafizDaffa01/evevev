<?php

namespace App\Actions\Wallet;

use App\Enums\TopupStatus;
use App\Enums\WalletTransactionType;
use App\Models\TokenPack;
use App\Models\Topup;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseTokenPack
{
    /**
     * Buy a kWh token pack with a simulated payment and credit the wallet.
     *
     * The optional idempotency key makes a retried or double-clicked request
     * return the original top up instead of crediting the wallet twice.
     *
     * @throws ValidationException
     */
    public function handle(
        User $user,
        TokenPack $pack,
        string $paymentMethod = 'qris',
        ?string $idempotencyKey = null,
    ): Topup {
        if (! $pack->is_active) {
            throw ValidationException::withMessages([
                'pack' => 'Paket ini tidak tersedia.',
            ]);
        }

        $doneKey = $idempotencyKey !== null ? $this->doneKey($user, $idempotencyKey) : null;
        $lockKey = $idempotencyKey !== null ? $this->lockKey($user, $idempotencyKey) : null;

        if ($doneKey !== null) {
            $existingId = Cache::get($doneKey);

            if (is_int($existingId) || (is_string($existingId) && ctype_digit($existingId))) {
                return Topup::query()->findOrFail((int) $existingId);
            }
        }

        if ($lockKey !== null && ! Cache::add($lockKey, true, 30)) {
            throw ValidationException::withMessages([
                'pack' => 'Pembayaran sedang diproses.',
            ]);
        }

        try {
            $topup = DB::transaction(function () use ($user, $pack, $paymentMethod): Topup {
                $topup = Topup::query()->create([
                    'user_id' => $user->getKey(),
                    'token_pack_id' => $pack->getKey(),
                    'reference' => 'TOPUP-'.strtoupper(Str::random(8)),
                    'amount_idr' => $pack->price_idr,
                    'tokens_granted' => $pack->total_kwh,
                    'status' => TopupStatus::Paid,
                    'payment_method' => $paymentMethod,
                ]);

                $topup->forceFill([
                    'paid_at' => now(),
                ])->save();

                Wallet::forUser($user)->credit(
                    $pack->total_kwh,
                    WalletTransactionType::Topup,
                    $topup->reference,
                    'Top up '.$pack->name,
                );

                return $topup;
            });
        } finally {
            if ($lockKey !== null) {
                Cache::forget($lockKey);
            }
        }

        if ($doneKey !== null) {
            Cache::put($doneKey, $topup->getKey(), now()->addDay());
        }

        return $topup;
    }

    /**
     * Cache key remembering a completed purchase for an idempotency token.
     */
    protected function doneKey(User $user, string $idempotencyKey): string
    {
        return 'topup:done:'.$user->getKey().':'.$idempotencyKey;
    }

    /**
     * Cache key guarding an in-flight purchase for an idempotency token.
     */
    protected function lockKey(User $user, string $idempotencyKey): string
    {
        return 'topup:lock:'.$user->getKey().':'.$idempotencyKey;
    }
}
