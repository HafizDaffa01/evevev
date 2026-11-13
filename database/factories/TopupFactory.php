<?php

namespace Database\Factories;

use App\Enums\TopupStatus;
use App\Models\TokenPack;
use App\Models\Topup;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Topup>
 */
class TopupFactory extends Factory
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
            'token_pack_id' => TokenPack::factory(),
            'reference' => 'TOPUP-'.strtoupper(fake()->unique()->bothify('########')),
            'amount_idr' => 50000,
            'tokens_granted' => 20,
            'status' => TopupStatus::Pending,
            'payment_method' => null,
            'paid_at' => null,
            'expires_at' => now()->addMinutes(15),
        ];
    }

    /**
     * Indicate that the top up has been paid.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TopupStatus::Paid,
            'payment_method' => 'qris',
            'paid_at' => now(),
        ]);
    }
}
