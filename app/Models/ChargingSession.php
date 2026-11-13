<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\SessionState;
use Database\Factories\ChargingSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $vehicle_id
 * @property int $station_id
 * @property int $charger_id
 * @property int $tariff_id
 * @property string $reference
 * @property SessionState $state
 * @property PaymentStatus $payment_status
 * @property string $meter_start_kwh
 * @property string $meter_end_kwh
 * @property string $energy_kwh
 * @property string $price_per_kwh
 * @property int $service_fee
 * @property int $target_soc
 * @property int $simulation_speed
 * @property int $cost_energy
 * @property int $cost_service
 * @property int $total_cost
 * @property string $tokens_deducted
 * @property Carbon|null $started_at
 * @property Carbon|null $ended_at
 */
#[Fillable([
    'user_id',
    'vehicle_id',
    'station_id',
    'charger_id',
    'tariff_id',
    'reference',
    'state',
    'payment_status',
    'meter_start_kwh',
    'price_per_kwh',
    'service_fee',
    'target_soc',
    'simulation_speed',
    'started_at',
])]
class ChargingSession extends Model
{
    /** @use HasFactory<ChargingSessionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'state' => SessionState::class,
            'payment_status' => PaymentStatus::class,
            'meter_start_kwh' => 'decimal:4',
            'meter_end_kwh' => 'decimal:4',
            'energy_kwh' => 'decimal:4',
            'price_per_kwh' => 'decimal:2',
            'service_fee' => 'integer',
            'target_soc' => 'integer',
            'simulation_speed' => 'integer',
            'cost_energy' => 'integer',
            'cost_service' => 'integer',
            'total_cost' => 'integer',
            'tokens_deducted' => 'decimal:4',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    /**
     * Get the driver that started the session.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the vehicle being charged, if the driver picked one.
     *
     * @return BelongsTo<Vehicle, $this>
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Get the station hosting the session.
     *
     * @return BelongsTo<Station, $this>
     */
    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    /**
     * Get the charger used by the session.
     *
     * @return BelongsTo<Charger, $this>
     */
    public function charger(): BelongsTo
    {
        return $this->belongsTo(Charger::class);
    }

    /**
     * Get the tariff snapshot the session was priced with.
     *
     * @return BelongsTo<Tariff, $this>
     */
    public function tariff(): BelongsTo
    {
        return $this->belongsTo(Tariff::class);
    }

    /**
     * Limit the query to sessions that are still consuming energy.
     *
     * @param  Builder<ChargingSession>  $query
     */
    #[Scope]
    protected function running(Builder $query): void
    {
        $query->whereIn('state', [SessionState::Pending, SessionState::Charging]);
    }

    /**
     * Limit the query to sessions that already ended.
     *
     * @param  Builder<ChargingSession>  $query
     */
    #[Scope]
    protected function finished(Builder $query): void
    {
        $query->whereIn('state', [SessionState::Completed, SessionState::Cancelled, SessionState::Failed]);
    }

    /**
     * Determine if the session can still charge energy.
     */
    public function isRunning(): bool
    {
        return $this->state->isRunning();
    }

    /**
     * Price the energy delivered so far using the tariff snapshot.
     */
    public function applyBilling(float $meterEndKwh): void
    {
        $energyKwh = max(0, round($meterEndKwh - (float) $this->meter_start_kwh, 4));

        $costEnergy = (int) round($energyKwh * (float) $this->price_per_kwh);
        $costService = $this->service_fee;

        $this->forceFill([
            'meter_end_kwh' => $meterEndKwh,
            'energy_kwh' => $energyKwh,
            'cost_energy' => $costEnergy,
            'cost_service' => $costService,
            'total_cost' => $costEnergy + $costService,
        ]);
    }

    /**
     * Get the kWh wallet tokens required to settle the session.
     */
    public function requiredTokens(): float
    {
        return $this->requiredTokensFor((float) $this->energy_kwh);
    }

    /**
     * Get the kWh wallet tokens required for a given amount of energy.
     */
    public function requiredTokensFor(float $energyKwh): float
    {
        $pricePerKwh = (float) $this->price_per_kwh;

        if ($pricePerKwh <= 0) {
            return 0.0;
        }

        return round($energyKwh + $this->service_fee / $pricePerKwh, 4);
    }
}
