<?php

use App\Models\Charger;
use App\Models\Station;
use App\Models\Tariff;
use App\Models\TokenPack;
use App\Models\User;
use App\Models\Vehicle;

test('the seeder only creates the admin and reference data', function () {
    $this->seed();

    $admin = User::query()->where('email', 'admin@evpower.test')->firstOrFail();

    expect(User::query()->count())->toBe(1)
        ->and($admin->isAdmin())->toBeTrue()
        ->and(Station::query()->count())->toBe(0)
        ->and(Charger::query()->count())->toBe(0)
        ->and(Vehicle::query()->count())->toBe(0)
        ->and(Tariff::query()->count())->toBe(4)
        ->and(TokenPack::query()->count())->toBe(5);
});
