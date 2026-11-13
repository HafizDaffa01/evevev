<?php

namespace Database\Factories;

use App\Enums\ConnectorType;
use App\Enums\VehicleType;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->randomElement(['BYD Seal', 'Wuling Air EV', 'Hyundai Ioniq 5', 'Gesits G1']),
            'type' => VehicleType::Car,
            'brand' => fake()->randomElement(['BYD', 'Wuling', 'Hyundai', 'Gesits']),
            'model' => fake()->bothify('EV-###'),
            'plate_number' => strtoupper(fake()->bothify('AB #### CD')),
            'battery_capacity_kwh' => fake()->randomElement([18, 44, 60, 82]),
            'connector_type' => ConnectorType::Ccs2,
            'is_primary' => false,
        ];
    }

    /**
     * Indicate that the vehicle is an electric motorcycle.
     */
    public function motorcycle(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Gesits G1',
            'type' => VehicleType::Motorcycle,
            'brand' => 'Gesits',
            'battery_capacity_kwh' => 1.5,
            'connector_type' => ConnectorType::AcSocket,
        ]);
    }
}
