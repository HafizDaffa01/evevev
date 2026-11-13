<?php

namespace App\Actions\Charging;

use App\Models\ChargingSession;
use App\Models\Vehicle;
use Carbon\CarbonInterface;

/**
 * Simulates the EV Energy Meter & Billing Controller without hardware.
 *
 * Readings are derived from wall-clock time and the session's locked
 * simulation speed, so a missed poll never loses or duplicates energy.
 */
class EembcSimulator
{
    public const float START_SOC = 20.0;

    public const float TAPER_START_SOC = 80.0;

    public const float DEFAULT_BATTERY_KWH = 40.0;

    /**
     * The number of simulated seconds elapsed since the session started.
     */
    public function simulatedSeconds(ChargingSession $session, ?CarbonInterface $at = null): int
    {
        $startedAt = $session->started_at;

        if ($startedAt === null) {
            return 0;
        }

        $at ??= now();

        $seconds = $startedAt->diffInSeconds($at, false);

        return (int) max(0, round($seconds * max(1, $session->simulation_speed)));
    }

    /**
     * Read the simulated meter, power, state of charge, and temperature.
     */
    public function readingsFor(ChargingSession $session, ?CarbonInterface $at = null): ChargingReadings
    {
        $session->loadMissing(['charger', 'tariff', 'vehicle']);

        $seconds = $this->simulatedSeconds($session, $at);
        $hours = $seconds / 3600;

        $charger = $session->charger;
        $tariff = $session->tariff;

        if ($charger === null || $tariff === null) {
            return new ChargingReadings(
                soc: self::START_SOC,
                powerKw: 0.0,
                energyKwh: 0.0,
                temperatureCelsius: 30.0,
                elapsedSeconds: $seconds,
            );
        }

        $vehicle = $session->vehicle;
        $batteryKwh = $vehicle instanceof Vehicle && $vehicle->battery_capacity_kwh !== null
            ? (float) $vehicle->battery_capacity_kwh
            : self::DEFAULT_BATTERY_KWH;

        if ($batteryKwh <= 0) {
            $batteryKwh = self::DEFAULT_BATTERY_KWH;
        }

        $powerKw = max(0.0, (float) $charger->power_kw);
        $isAc = ! $tariff->charger_type->isDirectCurrent();

        $maxEnergyKwh = max(0.0, $batteryKwh * ((float) $session->target_soc - self::START_SOC) / 100);

        if ($isAc) {
            $energyKwh = min($powerKw * $hours, $maxEnergyKwh);
        } else {
            $constantPhaseKwh = $batteryKwh * (self::TAPER_START_SOC - self::START_SOC) / 100;
            $constantPhaseHours = $powerKw > 0 ? $constantPhaseKwh / $powerKw : INF;

            if ($hours <= $constantPhaseHours) {
                $energyKwh = $powerKw * $hours;
            } else {
                $taperPhaseKwh = ($batteryKwh / 4)
                    * (1 - exp(-4 * $powerKw * ($hours - $constantPhaseHours) / $batteryKwh));

                $energyKwh = $constantPhaseKwh + $taperPhaseKwh;
            }

            $energyKwh = min($energyKwh, $maxEnergyKwh);
        }

        $energyKwh = round(max(0.0, $energyKwh), 4);
        $soc = round(min(100.0, self::START_SOC + $energyKwh / $batteryKwh * 100), 2);

        $instantPowerKw = $isAc || $soc < self::TAPER_START_SOC
            ? $powerKw
            : $powerKw * (1 - 0.04 * ($soc - self::TAPER_START_SOC));

        $temperatureCelsius = round(
            30 + 0.12 * $instantPowerKw + sin($seconds / 120) * 1.5,
            1,
        );

        return new ChargingReadings(
            soc: $soc,
            powerKw: round($instantPowerKw, 2),
            energyKwh: $energyKwh,
            temperatureCelsius: $temperatureCelsius,
            elapsedSeconds: $seconds,
        );
    }
}
