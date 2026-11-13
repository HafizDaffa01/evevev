<?php

namespace App\Models;

use App\Enums\WalletTransactionType;
use App\Exceptions\InsufficientWalletBalance;
use Database\Factories\WalletFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int $user_id
 * @property string $balance_kwh
 * @property-read float|null $credits
 * @property-read float|null $debits
 */
#[Fillable(['user_id', 'balance_kwh'])]
class Wallet extends Model
{
    /** @use HasFactory<WalletFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'balance_kwh' => 'decimal:4',
        ];
    }

    /**
     * Get the driver that owns the wallet.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the ledger entries of the wallet.
     *
     * @return HasMany<WalletTransaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class)->latest('id');
    }

    /**
     * Get the wallet of the given driver, creating it when missing.
     */
    public static function forUser(User $user): self
    {
        return static::query()->firstOrCreate(
            ['user_id' => $user->getKey()],
            ['balance_kwh' => 0],
        );
    }

    /**
     * Add kWh tokens to the wallet and record the ledger entry.
     */
    public function credit(
        float $amountKwh,
        WalletTransactionType $type = WalletTransactionType::Topup,
        ?string $reference = null,
        ?string $description = null,
    ): WalletTransaction {
        return $this->applyChange($type, abs($amountKwh), $reference, $description);
    }

    /**
     * Remove kWh tokens from the wallet and record the ledger entry.
     */
    public function debit(
        float $amountKwh,
        WalletTransactionType $type = WalletTransactionType::Deduction,
        ?string $reference = null,
        ?string $description = null,
    ): WalletTransaction {
        return $this->applyChange($type, -abs($amountKwh), $reference, $description);
    }

    /**
     * Check whether the wallet holds enough kWh tokens for an amount.
     */
    public function hasEnoughKwh(float $amountKwh): bool
    {
        return (float) $this->balance_kwh >= $amountKwh;
    }

    /**
     * Apply a signed balance change and write the matching ledger entry.
     */
    protected function applyChange(
        WalletTransactionType $type,
        float $signedAmountKwh,
        ?string $reference,
        ?string $description,
    ): WalletTransaction {
        return DB::transaction(function () use ($type, $signedAmountKwh, $reference, $description): WalletTransaction {
            $wallet = static::query()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            $balanceAfter = round((float) $wallet->balance_kwh + $signedAmountKwh, 4);

            if ($balanceAfter < 0) {
                throw InsufficientWalletBalance::forAmount(abs($signedAmountKwh), (float) $wallet->balance_kwh);
            }

            $wallet->forceFill(['balance_kwh' => $balanceAfter])->save();

            $this->setRawAttributes($wallet->getAttributes(), sync: true);

            return $wallet->transactions()->create([
                'type' => $type,
                'amount_kwh' => abs($signedAmountKwh),
                'balance_after' => $balanceAfter,
                'reference' => $reference,
                'description' => $description,
            ]);
        });
    }
}
