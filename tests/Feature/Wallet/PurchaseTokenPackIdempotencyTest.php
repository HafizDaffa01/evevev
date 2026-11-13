<?php

use App\Actions\Wallet\PurchaseTokenPack;
use App\Models\TokenPack;
use App\Models\User;
use App\Models\Wallet;

test('a repeated idempotency key does not credit the wallet twice', function () {
    $user = User::factory()->create();
    $pack = TokenPack::factory()->create(['energy_kwh' => 20, 'bonus_kwh' => 0]);

    $first = (new PurchaseTokenPack)->handle($user, $pack, 'qris', 'token-1');
    $second = (new PurchaseTokenPack)->handle($user, $pack, 'qris', 'token-1');

    expect($second->is($first))->toBeTrue()
        ->and((float) $user->wallet->fresh()->balance_kwh)->toBe(20.0)
        ->and($user->topups()->count())->toBe(1);
});

test('a different idempotency key credits again', function () {
    $user = User::factory()->create();
    $pack = TokenPack::factory()->create(['energy_kwh' => 20, 'bonus_kwh' => 0]);

    (new PurchaseTokenPack)->handle($user, $pack, 'qris', 'token-1');
    (new PurchaseTokenPack)->handle($user, $pack, 'qris', 'token-2');

    expect((float) Wallet::forUser($user)->balance_kwh)->toBe(40.0);
});

test('a top up no longer expires immediately', function () {
    $user = User::factory()->create();
    $pack = TokenPack::factory()->create();

    $topup = (new PurchaseTokenPack)->handle($user, $pack);

    expect($topup->expires_at)->toBeNull();
});
