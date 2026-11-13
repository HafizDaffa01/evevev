<?php

namespace App\Actions\Charging;

/**
 * A single deterministic snapshot of what the EEMBC device would report.
 */
final readonly class ChargingReadings
{
    public function __construct(
        public float $soc,
        public float $powerKw,
        public float $energyKwh,
        public float $temperatureCelsius,
        public int $elapsedSeconds,
    ) {}
}
