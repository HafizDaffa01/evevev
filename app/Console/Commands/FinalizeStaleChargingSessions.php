<?php

namespace App\Console\Commands;

use App\Actions\Charging\EembcSimulator;
use App\Actions\Charging\StopChargingSession;
use App\Models\ChargingSession;
use App\Models\Wallet;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class FinalizeStaleChargingSessions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'charging:finalize-stale';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Finalize abandoned charging sessions that reached their target or ran too long';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $simulator = new EembcSimulator;
        $finalized = 0;

        ChargingSession::query()
            ->running()
            ->with(['charger.tariff', 'vehicle'])
            ->chunkById(100, function ($sessions) use ($simulator, &$finalized): void {
                foreach ($sessions as $session) {
                    $readings = $simulator->readingsFor($session);
                    $abandoned = $session->started_at !== null
                        && $session->started_at->lt(now()->subDay());
                    $walletExhausted = $session->requiredTokensFor($readings->energyKwh)
                        >= (float) Wallet::forUser($session->user)->balance_kwh;

                    if ($readings->soc < $session->target_soc && ! $abandoned && ! $walletExhausted) {
                        continue;
                    }

                    try {
                        (new StopChargingSession)->handle($session);
                        $finalized++;
                    } catch (ValidationException) {
                        // Another request finalized it first.
                    }
                }
            });

        $this->info("Finalized {$finalized} charging session(s).");

        return self::SUCCESS;
    }
}
