<?php

namespace Database\Factories;

use App\Enums\WalletTransactionType;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WalletTransaction>
 */
class WalletTransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amountKwh = fake()->randomFloat(4, 1, 50);

        return [
            'wallet_id' => Wallet::factory(),
            'type' => WalletTransactionType::Topup,
            'amount_kwh' => $amountKwh,
            'balance_after' => $amountKwh,
            'reference' => 'TOPUP-'.strtoupper(fake()->bothify('####????')),
            'description' => 'Top up paket kWh',
        ];
    }
}
