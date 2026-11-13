<?php

use App\Actions\Charging\SettleChargingSession;
use App\Enums\PaymentStatus;
use App\Exceptions\InsufficientWalletBalance;
use App\Models\ChargingSession;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Validation\ValidationException;

test('an unpaid session can be settled after a top up', function () {
    $user = User::factory()->create();
    Wallet::forUser($user)->credit(100);
    $session = ChargingSession::factory()->completed(30)->create([
        'user_id' => $user->id,
        'payment_status' => PaymentStatus::Unpaid,
        'tokens_deducted' => 0,
    ]);
    $session->applyBilling(30);
    $session->forceFill(['payment_status' => PaymentStatus::Unpaid, 'tokens_deducted' => 0])->save();

    $paid = (new SettleChargingSession)->handle($session->fresh());

    expect($paid->payment_status)->toBe(PaymentStatus::Paid)
        ->and((float) $paid->tokens_deducted)->toEqualWithDelta($paid->requiredTokens(), 0.0001)
        ->and((float) $user->wallet->fresh()->balance_kwh)->toBeLessThan(100);
});

test('a session cannot be settled twice', function () {
    $session = ChargingSession::factory()->completed(30)->create();

    expect(fn () => (new SettleChargingSession)->handle($session))
        ->toThrow(ValidationException::class);
});

test('a running session cannot be settled from the receipt', function () {
    $user = User::factory()->create();
    Wallet::forUser($user)->credit(100);
    $session = ChargingSession::factory()->charging()->create(['user_id' => $user->id]);

    expect(fn () => (new SettleChargingSession)->handle($session))
        ->toThrow(ValidationException::class);

    expect($session->fresh()->payment_status)->toBe(PaymentStatus::Unpaid);
});

test('settling fails when the wallet is still short', function () {
    $user = User::factory()->create();
    $session = ChargingSession::factory()->completed(30)->create(['user_id' => $user->id]);
    $session->forceFill(['payment_status' => PaymentStatus::Unpaid, 'tokens_deducted' => 0])->save();

    expect(fn () => (new SettleChargingSession)->handle($session->fresh()))
        ->toThrow(InsufficientWalletBalance::class);
});
