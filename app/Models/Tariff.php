<?php

namespace App\Models;

use App\Enums\ChargerType;
use Database\Factories\TariffFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property ChargerType $charger_type
 * @property string $energy_price_per_kwh
 * @property int $service_fee
 * @property bool $is_active
 */
#[Fillable(['name', 'charger_type', 'energy_price_per_kwh', 'service_fee', 'is_active'])]
class Tariff extends Model
{
    /** @use HasFactory<TariffFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'charger_type' => ChargerType::class,
            'energy_price_per_kwh' => 'decimal:2',
            'service_fee' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the chargers billed with this tariff.
     *
     * @return HasMany<Charger, $this>
     */
    public function chargers(): HasMany
    {
        return $this->hasMany(Charger::class);
    }

    /**
     * Get the sessions billed with this tariff.
     *
     * @return HasMany<ChargingSession, $this>
     */
    public function chargingSessions(): HasMany
    {
        return $this->hasMany(ChargingSession::class);
    }

    /**
     * Limit the query to tariffs that can be assigned to new chargers.
     *
     * @param  Builder<Tariff>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Calculate the billing breakdown for a charged energy amount.
     *
     * @return array{energy: int, service: int, total: int}
     */
    public function calculateCost(float $energyKwh): array
    {
        $energyCost = (int) round($energyKwh * (float) $this->energy_price_per_kwh);

        return [
            'energy' => $energyCost,
            'service' => $this->service_fee,
            'total' => $energyCost + $this->service_fee,
        ];
    }
}
