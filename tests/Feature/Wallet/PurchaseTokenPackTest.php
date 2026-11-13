<?php

use App\Actions\Wallet\PurchaseTokenPack;
use App\Enums\TopupStatus;
use App\Enums\WalletTransactionType;
use App\Models\TokenPack;
use App\Models\User;
use Illuminate\Validation\ValidationException;

test('purchasing a token pack credits the wallet and marks the top up paid', function () {
    $user = User::factory()->create();
    $pack = TokenPack::factory()->create([
        'price_idr' => 50000,
        'energy_kwh' => 20,
        'bonus_kwh' => 1,
    ]);

    $topup = (new PurchaseTokenPack)->handle($user, $pack, 'qris');

    expect($topup->status)->toBe(TopupStatus::Paid)
        ->and($topup->amount_idr)->toBe(50000)
        ->and((float) $topup->tokens_granted)->toBe(21.0)
        ->and($topup->paid_at)->not->toBeNull()
        ->and($topup->payment_method)->toBe('qris')
        ->and($topup->reference)->toStartWith('TOPUP-')
        ->and((float) $user->wallet->fresh()->balance_kwh)->toBe(21.0)
        ->and($user->wallet->transactions()->first()->type)->toBe(WalletTransactionType::Topup);
});

test('an inactive token pack cannot be purchased', function () {
    $user = User::factory()->create();
    $pack = TokenPack::factory()->create(['is_active' => false]);

    expect(fn () => (new PurchaseTokenPack)->handle($user, $pack))
        ->toThrow(ValidationException::class);
});
