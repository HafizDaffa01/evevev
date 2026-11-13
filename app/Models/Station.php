<?php

namespace App\Models;

use App\Enums\StationStatus;
use Database\Factories\StationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $owner_id
 * @property string $name
 * @property string $brand
 * @property string $address
 * @property string $city
 * @property string|null $province
 * @property string|null $postal_code
 * @property string|null $latitude
 * @property string|null $longitude
 * @property string $operating_hours
 * @property StationStatus $status
 * @property-read int $chargers_count
 * @property-read int $available_chargers_count
 */
#[Fillable([
    'owner_id',
    'name',
    'brand',
    'address',
    'city',
    'province',
    'postal_code',
    'latitude',
    'longitude',
    'operating_hours',
    'status',
])]
class Station extends Model
{
    /** @use HasFactory<StationFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StationStatus::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    /**
     * Get the partner that owns the station.
     *
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Get the chargers installed at the station.
     *
     * @return HasMany<Charger, $this>
     */
    public function chargers(): HasMany
    {
        return $this->hasMany(Charger::class);
    }

    /**
     * Get the charging sessions hosted by the station.
     *
     * @return HasMany<ChargingSession, $this>
     */
    public function chargingSessions(): HasMany
    {
        return $this->hasMany(ChargingSession::class);
    }

    /**
     * Limit the query to stations that can accept charging sessions.
     *
     * @param  Builder<Station>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', StationStatus::Active);
    }
}
