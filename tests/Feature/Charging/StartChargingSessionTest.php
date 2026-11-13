<?php

use App\Actions\Charging\StartChargingSession;
use App\Enums\ChargerStatus;
use App\Enums\ConnectorType;
use App\Enums\SessionState;
use App\Enums\StationStatus;
use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\Station;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Wallet;
use Illuminate\Validation\ValidationException;

function startableCharger(): Charger
{
    return Charger::factory()->create(['status' => ChargerStatus::Available]);
}

function fundedDriver(float $balanceKwh = 10): User
{
    $user = User::factory()->create();
    Wallet::forUser($user)->credit($balanceKwh);

    return $user;
}

test('starting a session snapshots the tariff and reserves the charger', function () {
    $user = fundedDriver();
    $vehicle = Vehicle::factory()->create(['user_id' => $user->id, 'connector_type' => ConnectorType::Ccs2]);
    $charger = startableCharger();

    $session = (new StartChargingSession)->handle($user, $charger, $vehicle, 90, 60);

    expect($session->state)->toBe(SessionState::Charging)
        ->and($session->target_soc)->toBe(90)
        ->and($session->simulation_speed)->toBe(60)
        ->and((float) $session->price_per_kwh)->toBe((float) $charger->tariff->energy_price_per_kwh)
        ->and($session->service_fee)->toBe($charger->tariff->service_fee)
        ->and($session->started_at)->not->toBeNull()
        ->and($session->reference)->toStartWith('TRX-')
        ->and($session->station_id)->toBe($charger->station_id)
        ->and($charger->fresh()->status)->toBe(ChargerStatus::Charging);
});

test('a charger that is not available cannot be started', function () {
    $user = fundedDriver();
    $vehicle = Vehicle::factory()->create(['user_id' => $user->id]);

    expect(fn () => (new StartChargingSession)->handle(
        $user,
        Charger::factory()->create(['status' => ChargerStatus::Offline]),
        $vehicle,
    ))->toThrow(ValidationException::class);
});

test('a charger with an incompatible connector is rejected', function () {
    $user = fundedDriver();
    $vehicle = Vehicle::factory()->motorcycle()->create(['user_id' => $user->id]);
    $charger = Charger::factory()->create([
        'status' => ChargerStatus::Available,
        'connector_type' => ConnectorType::Ccs2,
    ]);

    expect(fn () => (new StartChargingSession)->handle($user, $charger, $vehicle))
        ->toThrow(ValidationException::class);
});

test('a charger cannot host two running sessions', function () {
    $user = fundedDriver();
    $vehicle = Vehicle::factory()->create(['user_id' => $user->id]);
    $charger = startableCharger();

    (new StartChargingSession)->handle($user, $charger, $vehicle);

    expect(fn () => (new StartChargingSession)->handle($user, $charger->fresh(), $vehicle))
        ->toThrow(ValidationException::class);

    expect(ChargingSession::running()->count())->toBe(1);
});

test('a driver cannot charge a vehicle they do not own', function () {
    $user = fundedDriver();
    $foreignVehicle = Vehicle::factory()->create();

    expect(fn () => (new StartChargingSession)->handle($user, startableCharger(), $foreignVehicle))
        ->toThrow(ValidationException::class);
});

test('an invalid target state of charge is rejected', function () {
    $user = fundedDriver();
    $vehicle = Vehicle::factory()->create(['user_id' => $user->id]);

    expect(fn () => (new StartChargingSession)->handle($user, startableCharger(), $vehicle, 110))
        ->toThrow(ValidationException::class);
});

test('an invalid simulation speed is rejected', function () {
    $user = fundedDriver();
    $vehicle = Vehicle::factory()->create(['user_id' => $user->id]);

    expect(fn () => (new StartChargingSession)->handle($user, startableCharger(), $vehicle, 100, 0))
        ->toThrow(ValidationException::class);
});

test('a driver with an empty wallet cannot start a session', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->create(['user_id' => $user->id]);

    expect(fn () => (new StartChargingSession)->handle($user, startableCharger(), $vehicle))
        ->toThrow(ValidationException::class);

    expect(ChargingSession::query()->count())->toBe(0);
});

test('a charger at an inactive station cannot be started', function () {
    $user = fundedDriver();
    $vehicle = Vehicle::factory()->create(['user_id' => $user->id]);
    $station = Station::factory()->create(['status' => StationStatus::Inactive]);
    $charger = Charger::factory()->create([
        'station_id' => $station->id,
        'status' => ChargerStatus::Available,
    ]);

    expect(fn () => (new StartChargingSession)->handle($user, $charger, $vehicle))
        ->toThrow(ValidationException::class);
});
