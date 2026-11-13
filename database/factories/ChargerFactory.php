<?php

namespace Database\Factories;

use App\Enums\ChargerStatus;
use App\Enums\ConnectorType;
use App\Models\Charger;
use App\Models\Station;
use App\Models\Tariff;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Charger>
 */
class ChargerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'station_id' => Station::factory(),
            'tariff_id' => Tariff::factory(),
            'code' => 'DC-'.fake()->unique()->numberBetween(1, 99),
            'connector_type' => ConnectorType::Ccs2,
            'power_kw' => 50,
            'status' => ChargerStatus::Available,
            'serial_number' => strtoupper(fake()->bothify('CHG-####-????')),
        ];
    }

    /**
     * Indicate that the charger is a slow AC unit for motorcycles.
     */
    public function acSlow(): static
    {
        return $this->state(fn (array $attributes) => [
            'code' => 'AC-'.fake()->unique()->numberBetween(1, 99),
            'connector_type' => ConnectorType::AcSocket,
            'power_kw' => 3.3,
        ]);
    }

    /**
     * Indicate that the charger is currently in use.
     */
    public function charging(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ChargerStatus::Charging,
        ]);
    }
}
