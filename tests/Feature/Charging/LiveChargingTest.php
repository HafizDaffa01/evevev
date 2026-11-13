<?php

use App\Actions\Charging\EembcSimulator;
use App\Enums\SessionState;
use App\Models\ChargingSession;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

test('polling a running session does not write to the database', function () {
    Carbon::setTestNow('2026-11-12 10:00:00');

    $user = User::factory()->create();
    Wallet::forUser($user)->credit(100);

    $session = ChargingSession::factory()->charging()->create([
        'user_id' => $user->id,
        'target_soc' => 100,
        'simulation_speed' => 1,
        'started_at' => Carbon::parse('2026-11-12 10:00:00'),
    ]);

    $before = $session->fresh()->toArray();

    Carbon::setTestNow('2026-11-12 10:05:00');

    $this->actingAs($user);
    Livewire::test('pages::charging.show', ['session' => $session])->call('tick');

    $after = $session->fresh()->toArray();

    expect($after['energy_kwh'])->toBe($before['energy_kwh'])
        ->and($after['updated_at'])->toBe($before['updated_at'])
        ->and($session->fresh()->state)->toBe(SessionState::Charging);

    Carbon::setTestNow();
});

test('the live estimate matches the model settlement tokens', function () {
    Carbon::setTestNow('2026-11-12 10:00:00');

    $user = User::factory()->create();
    Wallet::forUser($user)->credit(100);

    $session = ChargingSession::factory()->charging()->create([
        'user_id' => $user->id,
        'simulation_speed' => 60,
        'started_at' => Carbon::parse('2026-11-12 10:00:00'),
        'target_soc' => 100,
    ]);

    $this->actingAs($user);
    Carbon::setTestNow('2026-11-12 10:00:20');

    $component = Livewire::test('pages::charging.show', ['session' => $session]);

    $readings = (new EembcSimulator)->readingsFor($session->fresh());

    expect($component->instance()->requiredTokens)
        ->toEqualWithDelta($session->fresh()->requiredTokensFor($readings->energyKwh), 0.0001);

    Carbon::setTestNow();
});

test('the simulator survives a charger that was deleted', function () {
    $session = ChargingSession::factory()->charging()->create();

    $session->charger->delete();

    $readings = (new EembcSimulator)->readingsFor($session->fresh());

    expect($readings->energyKwh)->toBe(0.0)
        ->and($readings->soc)->toBe(20.0)
        ->and($readings->powerKw)->toBe(0.0);
});
