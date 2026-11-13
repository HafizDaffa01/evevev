<?php

namespace App\Models;

use Database\Factories\TokenPackFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property int $price_idr
 * @property string $energy_kwh
 * @property string $bonus_kwh
 * @property bool $is_active
 * @property int $sort_order
 * @property-read float $total_kwh
 */
#[Fillable(['name', 'price_idr', 'energy_kwh', 'bonus_kwh', 'is_active', 'sort_order'])]
#[Appends(['total_kwh'])]
class TokenPack extends Model
{
    /** @use HasFactory<TokenPackFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_idr' => 'integer',
            'energy_kwh' => 'decimal:2',
            'bonus_kwh' => 'decimal:2',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * The kWh a driver receives after paying for the pack.
     *
     * @return Attribute<float, never>
     */
    protected function totalKwh(): Attribute
    {
        return Attribute::get(
            fn (): float => (float) $this->energy_kwh + (float) $this->bonus_kwh,
        );
    }

    /**
     * Get the top ups that purchased this pack.
     *
     * @return HasMany<Topup, $this>
     */
    public function topups(): HasMany
    {
        return $this->hasMany(Topup::class);
    }

    /**
     * Limit the query to packs that can be purchased.
     *
     * @param  Builder<TokenPack>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
