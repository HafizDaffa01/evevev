<?php

use App\Enums\ChargerStatus;
use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\TokenPack;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Wallet;
use Livewire\Livewire;

test('buying a token pack dispatches the receipt printer event', function () {
    $user = User::factory()->create();
    $pack = TokenPack::factory()->create([
        'name' => 'Paket Hemat',
        'energy_kwh' => 20,
        'bonus_kwh' => 1,
        'price_idr' => 50000,
    ]);

    $this->actingAs($user);

    Livewire::test('pages::wallet.index')
        ->set('selectedPackId', $pack->id)
        ->call('purchase')
        ->assertHasNoErrors()
        ->assertDispatched('receipt-printed', function (string $name, array $params): bool {
            $receipt = $params['receipt'];

            return $receipt['title'] === 'STRUK TOP UP'
                && $receipt['status'] === 'LUNAS'
                && collect($receipt['lines'])->contains(
                    fn (array $line): bool => $line['label'] === 'Paket' && $line['value'] === 'Paket Hemat',
                );
        });
});

test('starting a charging session flashes a receipt for the charging page', function () {
    $user = User::factory()->create();
    Wallet::forUser($user)->credit(50);
    $vehicle = Vehicle::factory()->create(['user_id' => $user->id]);
    $charger = Charger::factory()->create(['status' => ChargerStatus::Available]);

    $this->actingAs($user);

    $component = Livewire::test('pages::stations.index')
        ->set('chargerId', $charger->id)
        ->set('vehicleId', $vehicle->id)
        ->set('targetSoc', 100)
        ->set('simulationSpeed', 60)
        ->call('start');

    $session = ChargingSession::query()->latest('id')->firstOrFail();

    $component
        ->assertRedirect(route('charging.show', $session))
        ->assertSessionHas('receipt', function (array $receipt): bool {
            return $receipt['title'] === 'STRUK PENGISIAN'
                && $receipt['status'] === 'LUNAS'
                && str_contains($receipt['footer'], 'pembayaran final');
        });
});

test('the charging page dispatches the receipt printer event when a receipt is flashed', function () {
    $user = User::factory()->create();
    $session = ChargingSession::factory()->charging()->create(['user_id' => $user->id]);

    $this->actingAs($user);
    $this->withSession(['receipt' => [
        'title' => 'STRUK PENGISIAN',
        'reference' => $session->reference,
        'lines' => [],
        'total' => 'Rp 0',
        'status' => 'LUNAS',
        'footer' => 'Simulasi SPKLU',
    ]]);

    Livewire::test('pages::charging.show', ['session' => $session])
        ->assertDispatched('receipt-printed');
});

test('starting a session shows the same receipt on the charging page', function () {
    $user = User::factory()->create();
    Wallet::forUser($user)->credit(50);
    $vehicle = Vehicle::factory()->create(['user_id' => $user->id]);
    $charger = Charger::factory()->create(['status' => ChargerStatus::Available]);

    $this->actingAs($user);

    Livewire::test('pages::stations.index')
        ->set('chargerId', $charger->id)
        ->set('vehicleId', $vehicle->id)
        ->set('targetSoc', 100)
        ->set('simulationSpeed', 60)
        ->call('start');

    $session = ChargingSession::query()->latest('id')->firstOrFail();

    Livewire::test('pages::charging.show', ['session' => $session])
        ->assertDispatched('receipt-printed', function (string $name, array $params) use ($session): bool {
            return $params['receipt']['reference'] === $session->reference
                && $params['receipt']['title'] === 'STRUK PENGISIAN'
                && str_contains($params['receipt']['footer'], 'pembayaran final');
        });
});

test('the receipt printer dialog traps focus and stays usable on short screens', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('x-trap.noscroll="open"', false)
        ->assertSee('max-h-[90vh]', false)
        ->assertSee('motion-reduce:animate-none', false)
        ->assertSee('data-receipt-printer', false);
});
