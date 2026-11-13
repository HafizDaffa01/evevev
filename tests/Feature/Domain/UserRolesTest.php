<?php

use App\Enums\UserRole;
use App\Models\User;

test('new users receive the driver role by default', function () {
    $user = User::factory()->create();

    expect($user->role)->toBe(UserRole::User)
        ->and($user->isAdmin())->toBeFalse()
        ->and($user->isOwner())->toBeFalse();
});

test('owners and admins are recognised by their role', function () {
    $owner = User::factory()->owner()->create();
    $admin = User::factory()->admin()->create();

    expect($owner->isOwner())->toBeTrue()
        ->and($owner->isAdmin())->toBeFalse()
        ->and($admin->isAdmin())->toBeTrue()
        ->and($admin->isOwner())->toBeFalse();
});

test('only the driver role is recognised as a driver', function () {
    expect(User::factory()->create()->isDriver())->toBeTrue()
        ->and(User::factory()->owner()->create()->isDriver())->toBeFalse()
        ->and(User::factory()->admin()->create()->isDriver())->toBeFalse();
});

test('a role cannot be mass assigned', function () {
    $user = User::create([
        'name' => 'Driver',
        'email' => 'driver@example.com',
        'password' => 'password',
        'role' => UserRole::Admin,
    ]);

    expect($user->fresh()->role)->toBe(UserRole::User);
});

test('assigning a role persists it', function () {
    $user = User::factory()->create();

    $user->assignRole(UserRole::Admin);

    expect($user->fresh()->role)->toBe(UserRole::Admin);
});
