<?php

namespace App\Models;

use App\Enums\WalletTransactionType;
use Database\Factories\WalletTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $wallet_id
 * @property WalletTransactionType $type
 * @property string $amount_kwh
 * @property string $balance_after
 * @property string|null $reference
 * @property string|null $description
 */
#[Fillable(['wallet_id', 'type', 'amount_kwh', 'balance_after', 'reference', 'description'])]
class WalletTransaction extends Model
{
    /** @use HasFactory<WalletTransactionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => WalletTransactionType::class,
            'amount_kwh' => 'decimal:4',
            'balance_after' => 'decimal:4',
        ];
    }

    /**
     * Get the wallet the entry belongs to.
     *
     * @return BelongsTo<Wallet, $this>
     */
    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    /**
     * Determine if the entry added tokens to the wallet.
     */
    public function isCredit(): bool
    {
        return $this->type->increasesBalance();
    }
}
