<?php

use App\Models\Charger;
use App\Models\Station;
use App\Models\Tariff;

test('landing page shows the partner and driver calls to action', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Cari SPKLU Terdekat')
        ->assertSee('Jadi Mitra Minimarket')
        ->assertSee('Daftar sebagai Pengguna')
        ->assertSee('EEMBC');
});

test('landing page lists active stations for drivers', function () {
    $station = Station::factory()->create(['name' => 'Indomaret Test']);

    Charger::factory()->create(['station_id' => $station->getKey()]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Indomaret Test')
        ->assertSee('1/1 tersedia')
        ->assertSee('Rute ke sini');
});

test('landing page lists the active tariffs', function () {
    Tariff::factory()->create([
        'name' => 'DC Fast Test',
        'energy_price_per_kwh' => 2500,
        'service_fee' => 20000,
        'is_active' => true,
    ]);

    Tariff::factory()->acSlow()->create(['is_active' => false]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('DC Fast Test')
        ->assertSee('Rp 2.500')
        ->assertDontSee('AC Slow');
});
