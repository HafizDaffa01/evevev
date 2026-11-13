<?php

use App\Enums\ChargerType;
use App\Models\Tariff;

test('the DC fast tariff matches the published receipt example', function () {
    $tariff = Tariff::factory()->create();

    expect($tariff->calculateCost(30.0))->toBe([
        'energy' => 74003,
        'service' => 25000,
        'total' => 99003,
    ]);
});

test('the motorcycle AC slow tariff uses its own service fee', function () {
    $tariff = Tariff::factory()->acSlow()->create();

    expect($tariff->calculateCost(3.0))->toBe([
        'energy' => 4950,
        'service' => 5000,
        'total' => 9950,
    ]);
});

test('tariff categories are cast to enums and can be filtered by activity', function () {
    $active = Tariff::factory()->create();
    Tariff::factory()->dcUltraFast()->create(['is_active' => false]);

    expect($active->charger_type)->toBe(ChargerType::DcFast)
        ->and(Tariff::active()->count())->toBe(1);
});
