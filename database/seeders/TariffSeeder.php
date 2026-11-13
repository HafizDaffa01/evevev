<?php

namespace Database\Seeders;

use App\Enums\ChargerType;
use App\Models\Tariff;
use Illuminate\Database\Seeder;

class TariffSeeder extends Seeder
{
    /**
     * Seed the charging tariffs used across the network.
     */
    public function run(): void
    {
        $tariffs = [
            [
                'name' => 'AC Slow',
                'charger_type' => ChargerType::AcSlow,
                'energy_price_per_kwh' => 1650.00,
                'service_fee' => 5000,
            ],
            [
                'name' => 'AC Medium',
                'charger_type' => ChargerType::AcMedium,
                'energy_price_per_kwh' => 2000.00,
                'service_fee' => 10000,
            ],
            [
                'name' => 'DC Fast',
                'charger_type' => ChargerType::DcFast,
                'energy_price_per_kwh' => 2466.78,
                'service_fee' => 25000,
            ],
            [
                'name' => 'DC Ultra Fast',
                'charger_type' => ChargerType::DcUltraFast,
                'energy_price_per_kwh' => 2795.00,
                'service_fee' => 35000,
            ],
        ];

        foreach ($tariffs as $tariff) {
            Tariff::query()->updateOrCreate(
                ['charger_type' => $tariff['charger_type']],
                [...$tariff, 'is_active' => true],
            );
        }
    }
}
