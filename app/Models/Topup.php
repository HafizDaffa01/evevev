<?php

namespace App\Models;

use App\Enums\TopupStatus;
use Carbon\CarbonImmutable;
use Database\Factories\TopupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $token_pack_id
 * @property string $reference
 * @property int $amount_idr
 * @property string $tokens_granted
 * @property TopupStatus $status
 * @property string|null $payment_method
 * @property CarbonImmutable|null $paid_at
 * @property CarbonImmutable|null $expires_at
 */
#[Fillable(['user_id', 'token_pack_id', 'reference', 'amount_idr', 'tokens_granted', 'status', 'payment_method'])]
class Topup extends Model
{
    /** @use HasFactory<TopupFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_idr' => 'integer',
            'tokens_granted' => 'decimal:4',
            'status' => TopupStatus::class,
            'paid_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Get the driver that made the top up.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the pack that was purchased.
     *
     * @return BelongsTo<TokenPack, $this>
     */
    public function tokenPack(): BelongsTo
    {
        return $this->belongsTo(TokenPack::class);
    }

    /**
     * Limit the query to top ups that are still waiting for payment.
     *
     * @param  Builder<Topup>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('status', TopupStatus::Pending);
    }

    /**
     * Determine if the top up can still be paid.
     */
    public function isPayable(): bool
    {
        return $this->status === TopupStatus::Pending
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}
