<?php

use App\Actions\Charging\EembcSimulator;
use App\Enums\SessionState;
use App\Models\ChargingSession;
use App\Models\Tariff;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;

function dcSession(float $battery = 60, int $targetSoc = 100, ?string $startedAt = '2026-11-12 10:00:00'): ChargingSession
{
    return ChargingSession::factory()->create([
        'vehicle_id' => Vehicle::factory()->create(['battery_capacity_kwh' => $battery])->id,
        'target_soc' => $targetSoc,
        'simulation_speed' => 1,
        'started_at' => $startedAt === null ? null : Carbon::parse($startedAt),
        'state' => SessionState::Charging,
    ]);
}

test('a session exposes its simulation settings with integer casts', function () {
    $session = ChargingSession::factory()->create([
        'target_soc' => 90,
        'simulation_speed' => 60,
    ]);

    expect($session->fresh()->target_soc)->toBe(90)
        ->and($session->fresh()->simulation_speed)->toBe(60);
});

test('a new session defaults to a full charge at real time speed', function () {
    $session = ChargingSession::factory()->create();

    expect($session->target_soc)->toBe(100)
        ->and($session->simulation_speed)->toBe(1);
});

test('a DC charger holds full power until 80 percent state of charge', function () {
    // 60 kWh battery, 50 kW charger: 20% -> 80% needs 36 kWh = 0.72 h.
    $session = dcSession();

    // 0.36 h simulated = 18 kWh delivered = 50% state of charge.
    $readings = (new EembcSimulator)->readingsFor(
        $session,
        Carbon::parse('2026-11-12 10:00:00')->addSeconds(1296),
    );

    expect($readings->energyKwh)->toBe(18.0)
        ->and($readings->soc)->toBe(50.0)
        ->and($readings->powerKw)->toBe(50.0)
        ->and($readings->temperatureCelsius)->toEqualWithDelta(36.0, 2.0)
        ->and($readings->elapsedSeconds)->toBe(1296);
});

test('a DC charger tapers to 20 percent power once the battery is full', function () {
    $session = dcSession();

    // Far past the point where 48 kWh (20% -> 100%) has been delivered.
    $readings = (new EembcSimulator)->readingsFor(
        $session,
        Carbon::parse('2026-11-12 10:00:00')->addSeconds(6000),
    );

    expect($readings->energyKwh)->toBe(48.0)
        ->and($readings->soc)->toBe(100.0)
        ->and($readings->powerKw)->toEqualWithDelta(10.0, 0.0001);
});

test('energy never exceeds the target state of charge', function () {
    $session = dcSession(targetSoc: 80);

    $readings = (new EembcSimulator)->readingsFor(
        $session,
        Carbon::parse('2026-11-12 10:00:00')->addHours(20),
    );

    expect($readings->energyKwh)->toBe(36.0)
        ->and($readings->soc)->toBe(80.0)
        ->and($readings->powerKw)->toBe(50.0);
});

test('an AC charger charges at constant power', function () {
    $session = ChargingSession::factory()->acSlow()->create([
        'vehicle_id' => Vehicle::factory()->create(['battery_capacity_kwh' => 60])->id,
        'simulation_speed' => 1,
        'started_at' => Carbon::parse('2026-11-12 10:00:00'),
        'state' => SessionState::Charging,
    ]);

    $readings = (new EembcSimulator)->readingsFor(
        $session,
        Carbon::parse('2026-11-12 11:00:00'),
    );

    expect($readings->powerKw)->toBe(3.3)
        ->and($readings->energyKwh)->toBe(3.3)
        ->and($readings->soc)->toBe(25.5);
});

test('the simulation speed multiplies the elapsed time', function () {
    $session = dcSession();
    $session->forceFill(['simulation_speed' => 60])->save();

    $seconds = (new EembcSimulator)->simulatedSeconds(
        $session,
        Carbon::parse('2026-11-12 10:00:30'),
    );

    expect($seconds)->toBe(1800);
});

test('a vehicle without a battery capacity falls back to a default', function () {
    $session = dcSession();
    $session->vehicle->forceFill(['battery_capacity_kwh' => null])->save();

    $readings = (new EembcSimulator)->readingsFor(
        $session,
        Carbon::parse('2026-11-12 10:10:00'),
    );

    expect($readings->energyKwh)->toBeGreaterThan(0.0)
        ->and(is_nan($readings->soc))->toBeFalse()
        ->and($readings->soc)->toBeLessThanOrEqual(100.0);
});

test('a session that has not started yet delivers nothing', function () {
    $session = dcSession(startedAt: null);

    $readings = (new EembcSimulator)->readingsFor($session, Carbon::parse('2026-11-12 10:10:00'));

    expect($readings->energyKwh)->toBe(0.0)
        ->and($readings->elapsedSeconds)->toBe(0);
});

test('a clock before the start time never returns negative energy', function () {
    $session = dcSession();

    $readings = (new EembcSimulator)->readingsFor(
        $session,
        Carbon::parse('2026-11-12 09:00:00'),
    );

    expect($readings->energyKwh)->toBe(0.0)
        ->and($readings->elapsedSeconds)->toBe(0);
});

test('the simulator uses the session tariff snapshot, not the charger current tariff', function () {
    $session = ChargingSession::factory()->acSlow()->create([
        'vehicle_id' => Vehicle::factory()->create(['battery_capacity_kwh' => 60])->id,
        'simulation_speed' => 1,
        'started_at' => Carbon::parse('2026-11-12 10:00:00'),
        'state' => SessionState::Charging,
    ]);

    // Re-point the charger to a DC tariff after the session started.
    $session->load('charger');
    $session->charger->forceFill(['tariff_id' => Tariff::factory()->create()->id])->save();

    $readings = (new EembcSimulator)->readingsFor(
        $session->fresh(),
        Carbon::parse('2026-11-12 11:00:00'),
    );

    expect($readings->powerKw)->toBe(3.3)
        ->and($readings->energyKwh)->toBe(3.3);
});
