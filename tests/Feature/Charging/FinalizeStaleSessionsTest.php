<?php

use App\Enums\SessionState;
use App\Models\ChargingSession;
use App\Models\User;
use App\Models\Wallet;

test('the scheduler finalizes sessions older than a day', function () {
    $session = ChargingSession::factory()->charging()->create([
        'started_at' => now()->subDays(2),
        'target_soc' => 100,
    ]);

    $this->artisan('charging:finalize-stale')->assertSuccessful();

    expect($session->fresh()->state)->toBe(SessionState::Completed);
});

test('the scheduler finalizes sessions whose wallet can no longer pay', function () {
    $user = User::factory()->create();
    Wallet::forUser($user)->credit(0.1);

    $session = ChargingSession::factory()->charging()->create([
        'user_id' => $user->id,
        'started_at' => now()->subMinutes(30),
        'target_soc' => 100,
    ]);

    $this->artisan('charging:finalize-stale')->assertSuccessful();

    expect($session->fresh()->state)->toBe(SessionState::Completed);
});

test('the scheduler leaves fresh funded sessions running', function () {
    $user = User::factory()->create();
    Wallet::forUser($user)->credit(100);

    $session = ChargingSession::factory()->charging()->create([
        'user_id' => $user->id,
        'started_at' => now()->subMinute(),
        'target_soc' => 100,
    ]);

    $this->artisan('charging:finalize-stale')->assertSuccessful();

    expect($session->fresh()->state)->toBe(SessionState::Charging);
});
