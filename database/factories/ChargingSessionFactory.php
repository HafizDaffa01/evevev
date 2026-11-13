<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Enums\SessionState;
use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\Tariff;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChargingSession>
 */
class ChargingSessionFactory extends Factory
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
            'charger_id' => Charger::factory(),
            'station_id' => fn (array $attributes) => $this->chargerFor($attributes['charger_id'])->station_id,
            'tariff_id' => fn (array $attributes) => $this->chargerFor($attributes['charger_id'])->tariff_id,
            'reference' => 'TRX-'.now()->format('Ymd').'-'.fake()->unique()->numerify('####'),
            'state' => SessionState::Pending,
            'payment_status' => PaymentStatus::Unpaid,
            'meter_start_kwh' => 0,
            'target_soc' => 100,
            'simulation_speed' => 1,
            'price_per_kwh' => fn (array $attributes) => $this->tariffFor($attributes['tariff_id'])->energy_price_per_kwh,
            'service_fee' => fn (array $attributes) => $this->tariffFor($attributes['tariff_id'])->service_fee,
        ];
    }

    /**
     * Resolve the charger a session is being generated for.
     */
    protected function chargerFor(int $chargerId): Charger
    {
        return Charger::query()->whereKey($chargerId)->firstOrFail();
    }

    /**
     * Resolve the tariff a session is being generated for.
     */
    protected function tariffFor(int $tariffId): Tariff
    {
        return Tariff::query()->whereKey($tariffId)->firstOrFail();
    }

    /**
     * Indicate that the session is actively delivering energy.
     */
    public function charging(): static
    {
        return $this->state(fn (array $attributes) => [
            'state' => SessionState::Charging,
            'started_at' => now()->subMinutes(12),
        ]);
    }

    /**
     * Indicate that the session runs on a slow AC charger for motorcycles.
     */
    public function acSlow(): static
    {
        return $this->state(fn (array $attributes) => [
            'charger_id' => Charger::factory()->acSlow()->state([
                'tariff_id' => Tariff::factory()->acSlow(),
            ]),
        ]);
    }

    /**
     * Indicate that the session already finished and was paid.
     */
    public function completed(float $energyKwh = 30): static
    {
        return $this->afterCreating(function (ChargingSession $session) use ($energyKwh): void {
            $session->applyBilling($energyKwh);

            $session->forceFill([
                'state' => SessionState::Completed,
                'payment_status' => PaymentStatus::Paid,
                'tokens_deducted' => $session->requiredTokens(),
                'started_at' => now()->subHour(),
                'ended_at' => now()->subMinutes(30),
            ])->save();
        });
    }
}
