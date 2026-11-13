<?php

use App\Enums\StationStatus;
use App\Enums\UserRole;
use App\Models\Station;
use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('registration validation errors return the user to the relevant step', function () {
    $this->from(route('register'))->post(route('register.store'), [
        'name' => 'Budi Driver',
        'email' => 'budi@example.com',
        'password' => 'short',
        'password_confirmation' => 'short',
    ])->assertRedirect(route('register'));

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('data-step="3"', false);
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});

test('registration creates a wallet and verifies the email', function () {
    $this->post(route('register.store'), [
        'name' => 'Budi Driver',
        'email' => 'budi@example.com',
        'phone' => '081234567890',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect();

    $user = User::query()->where('email', 'budi@example.com')->firstOrFail();

    expect($user->email_verified_at)->not->toBeNull()
        ->and($user->phone)->toBe('081234567890')
        ->and($user->wallet)->not->toBeNull()
        ->and((float) $user->wallet->balance_kwh)->toBe(0.0);
});

test('a registration can choose the driver role', function () {
    $this->post(route('register.store'), [
        'name' => 'Budi Driver',
        'email' => 'driver-role@example.com',
        'role' => 'user',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasNoErrors();

    expect(User::query()->where('email', 'driver-role@example.com')->firstOrFail()->role)
        ->toBe(UserRole::User);
});

test('a registration can choose the partner role', function () {
    $this->post(route('register.store'), [
        'name' => 'Ivan Mitra',
        'email' => 'mitra-role@example.com',
        'role' => 'owner',
        'station_name' => 'Indomaret Gejayan',
        'station_brand' => 'Indomaret',
        'station_address' => 'Jl. Gejayan No. 1',
        'station_city' => 'Yogyakarta',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasNoErrors();

    expect(User::query()->where('email', 'mitra-role@example.com')->firstOrFail()->role)
        ->toBe(UserRole::Owner);
});

test('a partner registration requires a station location', function () {
    $this->post(route('register.store'), [
        'name' => 'Ivan Mitra',
        'email' => 'mitra-no-location@example.com',
        'role' => 'owner',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors(['station_name', 'station_brand', 'station_address', 'station_city']);

    expect(User::query()->where('email', 'mitra-no-location@example.com')->exists())->toBeFalse();
});

test('a partner registration creates the station at the chosen location', function () {
    $this->post(route('register.store'), [
        'name' => 'Ivan Mitra',
        'email' => 'mitra-location@example.com',
        'role' => 'owner',
        'station_name' => 'Indomaret Gejayan',
        'station_brand' => 'Indomaret',
        'station_address' => 'Jl. Gejayan No. 1',
        'station_city' => 'Yogyakarta',
        'station_province' => 'DI Yogyakarta',
        'station_postal_code' => '55281',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasNoErrors();

    $user = User::query()->where('email', 'mitra-location@example.com')->firstOrFail();
    $station = $user->stations()->first();

    expect($station)->not->toBeNull()
        ->and($station->name)->toBe('Indomaret Gejayan')
        ->and($station->brand)->toBe('Indomaret')
        ->and($station->address)->toBe('Jl. Gejayan No. 1')
        ->and($station->city)->toBe('Yogyakarta')
        ->and($station->province)->toBe('DI Yogyakarta')
        ->and($station->postal_code)->toBe('55281')
        ->and($station->operating_hours)->toBe('24 Jam')
        ->and($station->status)->toBe(StationStatus::Active)
        ->and($user->stations()->count())->toBe(1);

    $this->actingAs($user)->get(route('operator.index'))
        ->assertOk()
        ->assertSee('Indomaret Gejayan');
});

test('the operator dashboard shows the registered station location', function () {
    $this->post(route('register.store'), [
        'name' => 'Ivan Mitra',
        'email' => 'mitra-dashboard@example.com',
        'role' => 'owner',
        'station_name' => 'Indomaret Gejayan',
        'station_brand' => 'Indomaret',
        'station_address' => 'Jl. Gejayan No. 1',
        'station_city' => 'Yogyakarta',
        'station_province' => 'DI Yogyakarta',
        'station_postal_code' => '55281',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasNoErrors();

    $user = User::query()->where('email', 'mitra-dashboard@example.com')->firstOrFail();

    $this->actingAs($user)->get(route('operator.index'))
        ->assertOk()
        ->assertSee('Jl. Gejayan No. 1')
        ->assertSee('DI Yogyakarta')
        ->assertSee('55281')
        ->assertSee('24 Jam');
});

test('a driver registration does not create a station', function () {
    $this->post(route('register.store'), [
        'name' => 'Budi Driver',
        'email' => 'driver-no-station@example.com',
        'role' => 'user',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasNoErrors();

    expect(Station::query()->count())->toBe(0);
});

test('a registration cannot claim the admin role', function () {
    $this->post(route('register.store'), [
        'name' => 'Not Admin',
        'email' => 'not-admin@example.com',
        'role' => 'admin',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('role');

    expect(User::query()->where('email', 'not-admin@example.com')->exists())->toBeFalse();
});
