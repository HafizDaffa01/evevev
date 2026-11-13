<?php

namespace App\Actions\Charging;

use App\Enums\ChargerStatus;
use App\Enums\PaymentStatus;
use App\Enums\SessionState;
use App\Enums\StationStatus;
use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StartChargingSession
{
    /**
     * Start a new charging session and reserve the charger.
     *
     * @throws ValidationException
     */
    public function handle(
        User $user,
        Charger $charger,
        Vehicle $vehicle,
        int $targetSoc = 100,
        int $simulationSpeed = 1,
    ): ChargingSession {
        $this->validateRequest($user, $charger, $vehicle, $targetSoc, $simulationSpeed);

        return DB::transaction(function () use ($user, $charger, $vehicle, $targetSoc, $simulationSpeed): ChargingSession {
            // Lock the charger row so two concurrent taps cannot both reserve it.
            $charger = Charger::query()->whereKey($charger->getKey())->lockForUpdate()->firstOrFail();
            $charger->loadMissing(['tariff', 'station']);

            if (! $charger->status->isAvailable()) {
                throw ValidationException::withMessages([
                    'charger' => 'Charger sedang tidak tersedia.',
                ]);
            }

            if ($charger->station->status !== StationStatus::Active) {
                throw ValidationException::withMessages([
                    'charger' => 'SPKLU sedang tidak aktif.',
                ]);
            }

            if ($charger->chargingSessions()->running()->exists()) {
                throw ValidationException::withMessages([
                    'charger' => 'Charger ini sedang digunakan.',
                ]);
            }

            $session = ChargingSession::query()->create([
                'user_id' => $user->getKey(),
                'vehicle_id' => $vehicle->getKey(),
                'station_id' => $charger->station_id,
                'charger_id' => $charger->getKey(),
                'tariff_id' => $charger->tariff_id,
                'reference' => $this->nextReference(),
                'state' => SessionState::Charging,
                'payment_status' => PaymentStatus::Unpaid,
                'meter_start_kwh' => 0,
                'price_per_kwh' => $charger->tariff->energy_price_per_kwh,
                'service_fee' => $charger->tariff->service_fee,
                'target_soc' => $targetSoc,
                'simulation_speed' => $simulationSpeed,
                'started_at' => now(),
            ]);

            $charger->forceFill(['status' => ChargerStatus::Charging])->save();

            return $session;
        });
    }

    /**
     * Validate the driver, vehicle, charger, and simulation settings.
     *
     * @throws ValidationException
     */
    protected function validateRequest(
        User $user,
        Charger $charger,
        Vehicle $vehicle,
        int $targetSoc,
        int $simulationSpeed,
    ): void {
        if ($vehicle->user_id !== $user->getKey()) {
            throw ValidationException::withMessages([
                'vehicle' => 'Kendaraan ini bukan milik Anda.',
            ]);
        }

        if ($vehicle->connector_type !== null && $vehicle->connector_type !== $charger->connector_type) {
            throw ValidationException::withMessages([
                'charger' => 'Konektor kendaraan tidak cocok dengan charger ini.',
            ]);
        }

        if (! $charger->status->isAvailable()) {
            throw ValidationException::withMessages([
                'charger' => 'Charger sedang tidak tersedia.',
            ]);
        }

        $charger->loadMissing('station');

        if ($charger->station->status !== StationStatus::Active) {
            throw ValidationException::withMessages([
                'charger' => 'SPKLU sedang tidak aktif.',
            ]);
        }

        if ($charger->chargingSessions()->running()->exists()) {
            throw ValidationException::withMessages([
                'charger' => 'Charger ini sedang digunakan.',
            ]);
        }

        if ($targetSoc < 20 || $targetSoc > 100) {
            throw ValidationException::withMessages([
                'target_soc' => 'Target pengisian tidak valid.',
            ]);
        }

        if ($simulationSpeed < 1 || $simulationSpeed > 120) {
            throw ValidationException::withMessages([
                'simulation_speed' => 'Kecepatan simulasi tidak valid.',
            ]);
        }

        if ((float) Wallet::forUser($user)->balance_kwh <= 0) {
            throw ValidationException::withMessages([
                'wallet' => 'Saldo token Anda kosong. Top up dulu sebelum mengisi daya.',
            ]);
        }
    }

    /**
     * Build a unique transaction reference without a count-then-insert race.
     */
    protected function nextReference(): string
    {
        return 'TRX-'.now()->format('Ymd').'-'.strtoupper(substr((string) Str::ulid(), -6));
    }
}
