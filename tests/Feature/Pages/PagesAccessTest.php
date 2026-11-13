<?php

use App\Enums\PaymentStatus;
use App\Enums\SessionState;
use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\Station;
use App\Models\TokenPack;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Wallet;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

test('a driver can open the station picker', function () {
    $user = User::factory()->create();
    Vehicle::factory()->create(['user_id' => $user->id]);
    $charger = Charger::factory()->create();

    $this->actingAs($user)
        ->get(route('stations.index'))
        ->assertOk()
        ->assertSee($charger->station->name)
        ->assertSee($charger->code);
});

test('guests are redirected away from the driver pages', function () {
    $this->get(route('stations.index'))->assertRedirect(route('login'));
});

test('the charging dashboard shows live readings for the running session', function () {
    $user = User::factory()->create();
    $session = ChargingSession::factory()->charging()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('charging.show', $session))
        ->assertOk()
        ->assertSee('EEMBC')
        ->assertSee($session->charger->code);
});

test('a session that already finished redirects to the receipt', function () {
    $user = User::factory()->create();
    $session = ChargingSession::factory()->completed()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('charging.show', $session))
        ->assertRedirect(route('charging.receipt', $session));
});

test('the receipt redirects a running session to the live dashboard', function () {
    $user = User::factory()->create();
    $session = ChargingSession::factory()->charging()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('charging.receipt', $session))
        ->assertRedirect(route('charging.show', $session));
});

test('a driver cannot watch another driver session', function () {
    $session = ChargingSession::factory()->charging()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('charging.show', $session))
        ->assertForbidden();
});

test('the dashboard auto stops when the target state of charge is reached', function () {
    Carbon::setTestNow('2026-11-12 10:00:00');
    $user = User::factory()->create();
    Wallet::forUser($user)->credit(100);
    $session = ChargingSession::factory()->charging()->create([
        'user_id' => $user->id,
        'target_soc' => 30,
        'simulation_speed' => 60,
        'started_at' => Carbon::parse('2026-11-12 10:00:00'),
    ]);

    $this->actingAs($user);
    Carbon::setTestNow('2026-11-12 10:01:00');

    Livewire::test('pages::charging.show', ['session' => $session])->call('tick');

    expect($session->fresh()->state)->toBe(SessionState::Completed);

    Carbon::setTestNow();
});

test('the receipt lists the billing breakdown and can settle an unpaid session', function () {
    $user = User::factory()->create();
    $session = ChargingSession::factory()->completed(30)->create(['user_id' => $user->id]);
    $session->forceFill(['payment_status' => PaymentStatus::Unpaid, 'tokens_deducted' => 0])->save();

    $this->actingAs($user)
        ->get(route('charging.receipt', $session))
        ->assertOk()
        ->assertSee($session->reference)
        ->assertSee('Belum Dibayar');

    Wallet::forUser($user)->credit(200);

    Livewire::test('pages::charging.receipt', ['session' => $session])
        ->call('settle')
        ->assertHasNoErrors();

    expect($session->fresh()->payment_status)->toBe(PaymentStatus::Paid);
});

test('a driver can open the wallet, history and garage pages', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('wallet.index'))->assertOk();
    $this->actingAs($user)->get(route('history.index'))->assertOk();
    $this->actingAs($user)->get(route('garage.index'))->assertOk();
});

test('a driver can buy a token pack from the wallet page', function () {
    $user = User::factory()->create();
    $pack = TokenPack::factory()->create(['energy_kwh' => 20, 'bonus_kwh' => 1, 'price_idr' => 50000]);

    $this->actingAs($user)->get(route('wallet.index'))
        ->assertOk()
        ->assertSee($pack->name);

    Livewire::test('pages::wallet.index')
        ->set('selectedPackId', $pack->id)
        ->call('purchase')
        ->assertHasNoErrors();

    expect((float) $user->wallet->fresh()->balance_kwh)->toBe(21.0);
});

test('a driver can add a vehicle to the garage', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test('pages::garage.index')
        ->set('name', 'Ioniq 5')
        ->set('type', 'mobil')
        ->set('batteryCapacityKwh', 72.6)
        ->set('connectorType', 'ccs2')
        ->call('add')
        ->assertHasNoErrors();

    expect($user->vehicles()->count())->toBe(1)
        ->and($user->vehicles()->first()->connector_type->value)->toBe('ccs2')
        ->and($user->vehicles()->first()->is_primary)->toBeTrue();
});

test('owners and admins cannot buy a token pack', function (string $state) {
    $user = User::factory()->{$state}()->create();
    $pack = TokenPack::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::wallet.index')
        ->set('selectedPackId', $pack->id)
        ->call('purchase')
        ->assertStatus(403);

    expect($user->topups()->count())->toBe(0);
})->with(['owner', 'admin']);

test('owners and admins cannot add a vehicle', function (string $state) {
    $user = User::factory()->{$state}()->create();

    $this->actingAs($user);

    Livewire::test('pages::garage.index')
        ->set('name', 'Ioniq 5')
        ->set('type', 'mobil')
        ->set('batteryCapacityKwh', 72.6)
        ->set('connectorType', 'ccs2')
        ->call('add')
        ->assertStatus(403);

    expect($user->vehicles()->count())->toBe(0);
})->with(['owner', 'admin']);

test('a driver cannot remove another driver vehicle', function () {
    $user = User::factory()->create();
    $foreign = Vehicle::factory()->create();
    $this->actingAs($user);

    Livewire::test('pages::garage.index')
        ->call('remove', $foreign->id)
        ->assertStatus(403);
});

test('owners and admins are redirected from the dashboard and charging pages to the operator dashboard', function (string $state) {
    $user = User::factory()->{$state}()->create();
    $session = ChargingSession::factory()->charging()->create(['user_id' => $user->id]);

    $routes = [
        route('dashboard'),
        route('charging.show', $session),
        route('charging.receipt', $session),
    ];

    foreach ($routes as $url) {
        $this->actingAs($user)->get($url)->assertRedirect(route('operator.index'));
    }
})->with(['owner', 'admin']);

test('an owner can open the operator dashboard and a driver cannot', function () {
    $this->actingAs(User::factory()->owner()->create())
        ->get(route('operator.index'))
        ->assertOk();

    $this->actingAs(User::factory()->create())
        ->get(route('operator.index'))
        ->assertForbidden();
});

test('an owner sees only their own stations on the operator dashboard', function () {
    $owner = User::factory()->owner()->create();
    Station::factory()->create(['owner_id' => $owner->id, 'name' => 'Indomaret Gejayan']);
    Station::factory()->create(['name' => 'Alfamart Lain']);

    $this->actingAs($owner)->get(route('operator.index'))
        ->assertOk()
        ->assertSee('Indomaret Gejayan')
        ->assertDontSee('Alfamart Lain');
});

test('an admin sees every station', function () {
    $admin = User::factory()->admin()->create();
    Station::factory()->create(['name' => 'Circle K Rest Area']);

    $this->actingAs($admin)->get(route('operator.index'))
        ->assertOk()
        ->assertSee('Circle K Rest Area');
});

test('a driver is sent to the garage when they have no vehicle', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('stations.index'))
        ->assertOk()
        ->assertSee('Garasi');
});

test('the driver dashboard summarises the wallet', function () {
    $user = User::factory()->create();
    Wallet::forUser($user)->credit(12.5);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('12,5');
});

test('owners and admins are redirected from the wallet, garage, stations and history pages', function (string $state) {
    $this->actingAs(User::factory()->{$state}()->create());

    foreach (['wallet.index', 'garage.index', 'stations.index', 'history.index'] as $route) {
        $this->get(route($route))->assertRedirect(route('operator.index'));
    }
})->with(['owner', 'admin']);

test('the sidebar shows operator-only navigation to owners and admins', function (string $state) {
    $user = User::factory()->{$state}()->create();

    $this->actingAs($user)->get(route('operator.index'))
        ->assertOk()
        ->assertSee('Operator')
        ->assertDontSee('Dompet')
        ->assertDontSee('Garasi');
})->with(['owner', 'admin']);

test('the sidebar shows driver navigation to drivers', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Dompet')
        ->assertSee('Garasi')
        ->assertDontSee('Operator');
});

test('owners and admins cannot start a charging session', function (string $state) {
    $user = User::factory()->{$state}()->create();

    $this->actingAs($user);

    Livewire::test('pages::stations.index')
        ->call('start')
        ->assertStatus(403);

    expect($user->chargingSessions()->count())->toBe(0);
})->with(['owner', 'admin']);

test('owners and admins cannot settle a charging session', function (string $state) {
    $user = User::factory()->{$state}()->create();
    $session = ChargingSession::factory()->completed()->create(['user_id' => $user->id]);
    $session->forceFill(['payment_status' => PaymentStatus::Unpaid, 'tokens_deducted' => 0])->save();
    Wallet::forUser($user)->credit(100);

    $this->actingAs($user);

    Livewire::test('pages::charging.receipt', ['session' => $session])
        ->call('settle')
        ->assertStatus(403);

    expect($session->fresh()->payment_status)->toBe(PaymentStatus::Unpaid);
})->with(['owner', 'admin']);

test('owners and admins cannot modify a vehicle', function (string $state) {
    $user = User::factory()->{$state}()->create();
    $vehicle = Vehicle::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user);

    Livewire::test('pages::garage.index')
        ->call('makePrimary', $vehicle->id)
        ->assertStatus(403);

    Livewire::test('pages::garage.index')
        ->call('remove', $vehicle->id)
        ->assertStatus(403);

    expect($user->vehicles()->count())->toBe(1);
})->with(['owner', 'admin']);
