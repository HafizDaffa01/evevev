<?php

use App\Enums\WalletTransactionType;
use App\Exceptions\InsufficientWalletBalance;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\QueryException;

test('crediting tokens updates the balance and records a ledger entry', function () {
    $wallet = Wallet::factory()->create(['balance_kwh' => 0]);

    $transaction = $wallet->credit(20.5, reference: 'TOPUP-1', description: 'Paket 20 kWh');

    expect((float) $wallet->balance_kwh)->toBe(20.5)
        ->and((float) $wallet->fresh()->balance_kwh)->toBe(20.5)
        ->and((float) $transaction->amount_kwh)->toBe(20.5)
        ->and((float) $transaction->balance_after)->toBe(20.5)
        ->and($transaction->type)->toBe(WalletTransactionType::Topup)
        ->and($transaction->reference)->toBe('TOPUP-1');
});

test('debiting tokens reduces the balance and records a deduction', function () {
    $wallet = Wallet::factory()->create(['balance_kwh' => 30]);

    $transaction = $wallet->debit(12.25, reference: 'TRX-1');

    expect((float) $wallet->balance_kwh)->toBe(17.75)
        ->and((float) $transaction->balance_after)->toBe(17.75)
        ->and($transaction->type)->toBe(WalletTransactionType::Deduction);
});

test('debiting more tokens than the balance fails without touching the wallet', function () {
    $wallet = Wallet::factory()->create(['balance_kwh' => 5]);

    expect(fn () => $wallet->debit(5.5))
        ->toThrow(InsufficientWalletBalance::class);

    expect((float) $wallet->fresh()->balance_kwh)->toBe(5.0)
        ->and($wallet->transactions()->count())->toBe(0);
});

test('a wallet is created once per user', function () {
    $user = User::factory()->create();

    $first = Wallet::forUser($user);
    $second = Wallet::forUser($user);

    expect($second->is($first))->toBeTrue()
        ->and($user->wallet()->count())->toBe(1);
});

test('the stored balance always matches the ledger', function () {
    $wallet = Wallet::factory()->create(['balance_kwh' => 0]);

    $wallet->credit(20.5, reference: 'TOPUP-1');
    $wallet->debit(5.25, reference: 'TRX-1');
    $wallet->credit(3, WalletTransactionType::Refund, reference: 'REFUND-1');

    $credits = $wallet->transactions()
        ->where('type', '!=', WalletTransactionType::Deduction->value)
        ->sum('amount_kwh');

    $debits = $wallet->transactions()
        ->where('type', WalletTransactionType::Deduction->value)
        ->sum('amount_kwh');

    expect((float) $wallet->fresh()->balance_kwh)
        ->toEqualWithDelta((float) $credits - (float) $debits, 0.0001)
        ->and((float) $wallet->fresh()->balance_kwh)->toBe(18.25);
});

test('a wallet reference cannot be recorded twice', function () {
    $wallet = Wallet::factory()->create(['balance_kwh' => 0]);
    $wallet->credit(10, reference: 'DUP');

    expect(fn () => $wallet->credit(5, reference: 'DUP'))
        ->toThrow(QueryException::class);

    expect((float) $wallet->fresh()->balance_kwh)->toBe(10.0)
        ->and($wallet->transactions()->count())->toBe(1);
});
