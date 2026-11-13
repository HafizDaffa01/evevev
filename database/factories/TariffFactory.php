<?php

namespace Database\Factories;

use App\Enums\ChargerType;
use App\Models\Tariff;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tariff>
 */
class TariffFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'DC Fast',
            'charger_type' => ChargerType::DcFast,
            'energy_price_per_kwh' => 2466.78,
            'service_fee' => 25000,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the tariff bills slow AC charging for motorcycles.
     */
    public function acSlow(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'AC Slow',
            'charger_type' => ChargerType::AcSlow,
            'energy_price_per_kwh' => 1650.00,
            'service_fee' => 5000,
        ]);
    }

    /**
     * Indicate that the tariff bills medium AC charging for cars.
     */
    public function acMedium(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'AC Medium',
            'charger_type' => ChargerType::AcMedium,
            'energy_price_per_kwh' => 2000.00,
            'service_fee' => 10000,
        ]);
    }

    /**
     * Indicate that the tariff bills ultra fast DC charging.
     */
    public function dcUltraFast(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'DC Ultra Fast',
            'charger_type' => ChargerType::DcUltraFast,
            'energy_price_per_kwh' => 2795.00,
            'service_fee' => 35000,
        ]);
    }
}
