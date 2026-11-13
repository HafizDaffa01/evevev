<?php

use App\Actions\Charging\StartChargingSession;
use App\Actions\Charging\StopChargingSession;
use App\Enums\ChargerStatus;
use App\Enums\PaymentStatus;
use App\Enums\SessionState;
use App\Enums\WalletTransactionType;
use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Wallet;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

function runningSessionFor(User $user, float $balanceKwh): ChargingSession
{
    Wallet::forUser($user)->credit($balanceKwh, reference: 'TEST');
    $vehicle = Vehicle::factory()->create(['user_id' => $user->id]);

    return (new StartChargingSession)->handle($user, Charger::factory()->create(), $vehicle, 100, 60);
}

test('stopping a session finalizes the bill and debits the wallet', function () {
    Carbon::setTestNow('2026-11-12 10:00:00');
    $user = User::factory()->create();
    $session = runningSessionFor($user, 100);

    Carbon::setTestNow('2026-11-12 10:00:22'); // 22 detik nyata x60 = 22 menit simulasi = 18,33 kWh
    $stopped = (new StopChargingSession)->handle($session);

    expect($stopped->state)->toBe(SessionState::Completed)
        ->and($stopped->payment_status)->toBe(PaymentStatus::Paid)
        ->and($stopped->ended_at)->not->toBeNull()
        ->and((float) $stopped->energy_kwh)->toBeGreaterThan(0)
        ->and($stopped->total_cost)->toBe($stopped->cost_energy + $stopped->cost_service)
        ->and((float) $stopped->tokens_deducted)->toEqualWithDelta($stopped->requiredTokens(), 0.0001)
        ->and((float) $user->wallet->fresh()->balance_kwh)
        ->toEqualWithDelta(100 - $stopped->requiredTokens(), 0.0001)
        ->and($session->charger->fresh()->status)->toBe(ChargerStatus::Available);

    expect($user->wallet->transactions()->first()->type)->toBe(WalletTransactionType::Deduction);

    Carbon::setTestNow();
});

test('a session stops as unpaid when the wallet cannot cover the bill', function () {
    Carbon::setTestNow('2026-11-12 10:00:00');
    $user = User::factory()->create();
    $session = runningSessionFor($user, 0.5);

    Carbon::setTestNow('2026-11-12 10:00:22');
    $stopped = (new StopChargingSession)->handle($session);

    expect($stopped->payment_status)->toBe(PaymentStatus::Unpaid)
        ->and((float) $stopped->tokens_deducted)->toBe(0.0)
        ->and((float) $user->wallet->fresh()->balance_kwh)->toBe(0.5);

    Carbon::setTestNow();
});

test('stopping immediately still charges the service fee', function () {
    Carbon::setTestNow('2026-11-12 10:00:00');
    $user = User::factory()->create();
    $session = runningSessionFor($user, 100);

    $stopped = (new StopChargingSession)->handle($session);

    expect((float) $stopped->energy_kwh)->toBe(0.0)
        ->and($stopped->cost_energy)->toBe(0)
        ->and($stopped->cost_service)->toBeGreaterThan(0)
        ->and($stopped->requiredTokens())->toBeGreaterThan(0.0)
        ->and($stopped->payment_status)->toBe(PaymentStatus::Paid);

    Carbon::setTestNow();
});

test('stopping a finished session does nothing', function () {
    Carbon::setTestNow('2026-11-12 10:00:00');
    $user = User::factory()->create();
    $session = runningSessionFor($user, 100);

    Carbon::setTestNow('2026-11-12 10:00:22');
    (new StopChargingSession)->handle($session);

    expect(fn () => (new StopChargingSession)->handle($session->fresh()))
        ->toThrow(ValidationException::class);

    Carbon::setTestNow();
});
