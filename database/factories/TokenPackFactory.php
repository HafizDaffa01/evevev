<?php

namespace Database\Factories;

use App\Models\TokenPack;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TokenPack>
 */
class TokenPackFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $energyKwh = fake()->randomElement([10, 20, 50]);

        return [
            'name' => "Paket {$energyKwh} kWh",
            'price_idr' => $energyKwh * 2500,
            'energy_kwh' => $energyKwh,
            'bonus_kwh' => 0,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
