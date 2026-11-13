<?php

use App\Enums\SessionState;
use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\Tariff;

test('a session inherits its station and tariff from the charger', function () {
    $charger = Charger::factory()->create();

    $session = ChargingSession::factory()->create(['charger_id' => $charger->getKey()]);

    expect($session->station_id)->toBe($charger->station_id)
        ->and($session->tariff_id)->toBe($charger->tariff_id)
        ->and((float) $session->price_per_kwh)->toBe((float) $charger->tariff->energy_price_per_kwh)
        ->and($session->state)->toBe(SessionState::Pending);
});

test('billing is calculated from the meter readings and the tariff snapshot', function () {
    $session = ChargingSession::factory()->create([
        'meter_start_kwh' => 5,
        'price_per_kwh' => 2466.78,
        'service_fee' => 25000,
    ]);

    $session->applyBilling(25);

    expect((float) $session->energy_kwh)->toBe(20.0)
        ->and($session->cost_energy)->toBe(49336)
        ->and($session->cost_service)->toBe(25000)
        ->and($session->total_cost)->toBe(74336);
});

test('a meter that did not move is billed as zero energy', function () {
    $session = ChargingSession::factory()->create([
        'meter_start_kwh' => 12,
        'price_per_kwh' => 2466.78,
        'service_fee' => 25000,
    ]);

    $session->applyBilling(10);

    expect((float) $session->energy_kwh)->toBe(0.0)
        ->and($session->cost_energy)->toBe(0)
        ->and($session->total_cost)->toBe(25000);
});

test('required tokens convert the service fee into kWh', function () {
    $session = ChargingSession::factory()->create([
        'price_per_kwh' => 2466.78,
        'service_fee' => 25000,
    ]);

    $session->applyBilling(5);

    expect($session->requiredTokens())->toEqualWithDelta(5.0 + 25000 / 2466.78, 0.0001);
});

test('the running scope excludes finished sessions', function () {
    ChargingSession::factory()->create();
    ChargingSession::factory()->charging()->create();
    ChargingSession::factory()->completed()->create();

    expect(ChargingSession::running()->count())->toBe(2)
        ->and(ChargingSession::finished()->count())->toBe(1);
});

test('the completed state keeps the tariff price snapshot when the tariff changes', function () {
    $session = ChargingSession::factory()->completed(30)->create();
    $tariff = Tariff::query()->findOrFail($session->tariff_id);

    $tariff->update(['energy_price_per_kwh' => 9999.99, 'service_fee' => 99999]);

    expect($session->fresh()->total_cost)->toBe(99003);
});
