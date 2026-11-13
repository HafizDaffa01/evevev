<?php

namespace App\Models;

use App\Enums\ConnectorType;
use App\Enums\VehicleType;
use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property VehicleType $type
 * @property string|null $brand
 * @property string|null $model
 * @property string|null $plate_number
 * @property string|null $battery_capacity_kwh
 * @property ConnectorType|null $connector_type
 * @property bool $is_primary
 */
#[Fillable([
    'user_id',
    'name',
    'type',
    'brand',
    'model',
    'plate_number',
    'battery_capacity_kwh',
    'connector_type',
    'is_primary',
])]
class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => VehicleType::class,
            'connector_type' => ConnectorType::class,
            'battery_capacity_kwh' => 'decimal:2',
            'is_primary' => 'boolean',
        ];
    }

    /**
     * Get the driver that owns the vehicle.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the sessions charged on the vehicle.
     *
     * @return HasMany<ChargingSession, $this>
     */
    public function chargingSessions(): HasMany
    {
        return $this->hasMany(ChargingSession::class);
    }

    /**
     * Limit the query to the driver's default vehicle.
     *
     * @param  Builder<Vehicle>  $query
     */
    #[Scope]
    protected function primary(Builder $query): void
    {
        $query->where('is_primary', true);
    }
}
