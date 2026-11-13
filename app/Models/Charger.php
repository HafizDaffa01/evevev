<?php

namespace App\Models;

use App\Enums\ChargerStatus;
use App\Enums\ConnectorType;
use Database\Factories\ChargerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $station_id
 * @property int $tariff_id
 * @property string $code
 * @property ConnectorType $connector_type
 * @property string $power_kw
 * @property ChargerStatus $status
 * @property string|null $serial_number
 */
#[Fillable(['station_id', 'tariff_id', 'code', 'connector_type', 'power_kw', 'status', 'serial_number'])]
class Charger extends Model
{
    /** @use HasFactory<ChargerFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'connector_type' => ConnectorType::class,
            'status' => ChargerStatus::class,
            'power_kw' => 'decimal:2',
            'last_heartbeat_at' => 'datetime',
        ];
    }

    /**
     * Get the station the charger is installed at.
     *
     * @return BelongsTo<Station, $this>
     */
    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    /**
     * Get the tariff applied to the charger.
     *
     * @return BelongsTo<Tariff, $this>
     */
    public function tariff(): BelongsTo
    {
        return $this->belongsTo(Tariff::class);
    }

    /**
     * Get every session that ran on the charger.
     *
     * @return HasMany<ChargingSession, $this>
     */
    public function chargingSessions(): HasMany
    {
        return $this->hasMany(ChargingSession::class);
    }

    /**
     * Get the session currently using the charger, if any.
     *
     * @return HasOne<ChargingSession, $this>
     */
    public function activeSession(): HasOne
    {
        return $this->hasOne(ChargingSession::class)->whereIn('state', ['pending', 'charging']);
    }

    /**
     * Limit the query to chargers that can start a new session.
     *
     * @param  Builder<Charger>  $query
     */
    #[Scope]
    protected function available(Builder $query): void
    {
        $query->where('status', ChargerStatus::Available);
    }
}
