<?php

namespace Database\Factories;

use App\Enums\StationStatus;
use App\Models\Station;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Station>
 */
class StationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $brand = fake()->randomElement(['Indomaret', 'Alfamart', 'Circle K']);
        $city = fake()->randomElement(['Yogyakarta', 'Bandung', 'Semarang', 'Surabaya', 'Jakarta Selatan']);

        return [
            'owner_id' => User::factory()->owner(),
            'name' => "{$brand} Point - {$city}",
            'brand' => $brand,
            'address' => fake()->streetAddress(),
            'city' => $city,
            'province' => fake()->randomElement(['DI Yogyakarta', 'Jawa Barat', 'Jawa Tengah', 'Jawa Timur', 'DKI Jakarta']),
            'postal_code' => fake()->postcode(),
            'latitude' => fake()->latitude(-8.5, -6.0),
            'longitude' => fake()->longitude(106.0, 112.0),
            'operating_hours' => '24 Jam',
            'status' => StationStatus::Active,
        ];
    }

    /**
     * Indicate that the station is closed for maintenance.
     */
    public function underMaintenance(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StationStatus::Maintenance,
        ]);
    }
}
