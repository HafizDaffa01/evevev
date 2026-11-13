<?php

use App\Models\Wallet;

test('the reconcile command passes when balances match', function () {
    $wallet = Wallet::factory()->create(['balance_kwh' => 0]);
    $wallet->credit(10, reference: 'A');
    $wallet->debit(3, reference: 'B');

    $this->artisan('wallet:reconcile')->assertSuccessful();
});

test('the reconcile command reports a mismatch', function () {
    $wallet = Wallet::factory()->create(['balance_kwh' => 0]);
    $wallet->credit(10, reference: 'A');
    $wallet->forceFill(['balance_kwh' => 99])->save();

    $this->artisan('wallet:reconcile')->assertExitCode(1);
});

test('the reconcile command can fix a mismatch', function () {
    $wallet = Wallet::factory()->create(['balance_kwh' => 0]);
    $wallet->credit(10, reference: 'A');
    $wallet->forceFill(['balance_kwh' => 99])->save();

    $this->artisan('wallet:reconcile', ['--fix' => true])->assertSuccessful();

    expect((float) $wallet->fresh()->balance_kwh)->toBe(10.0);
});
