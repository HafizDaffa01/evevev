<?php

namespace App\Console\Commands;

use App\Enums\WalletTransactionType;
use App\Models\Wallet;
use Illuminate\Console\Command;

class ReconcileWallets extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'wallet:reconcile {--fix : Correct the stored balance from the ledger}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Compare every wallet balance with its ledger entries';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $mismatches = 0;

        Wallet::query()
            ->withSum(
                ['transactions as credits' => fn ($query) => $query->where('type', '!=', WalletTransactionType::Deduction->value)],
                'amount_kwh',
            )
            ->withSum(
                ['transactions as debits' => fn ($query) => $query->where('type', WalletTransactionType::Deduction->value)],
                'amount_kwh',
            )
            ->chunkById(100, function ($wallets) use (&$mismatches): void {
                foreach ($wallets as $wallet) {
                    $expected = round((float) $wallet->credits - (float) $wallet->debits, 4);
                    $actual = (float) $wallet->balance_kwh;

                    if (abs($expected - $actual) < 0.0001) {
                        continue;
                    }

                    $mismatches++;

                    $this->warn(
                        "Wallet {$wallet->id} (user {$wallet->user_id}): stored {$actual} kWh, ledger {$expected} kWh",
                    );

                    if ($this->option('fix')) {
                        $wallet->forceFill(['balance_kwh' => $expected])->save();
                        $this->info("  corrected to {$expected} kWh");
                    }
                }
            });

        if ($mismatches === 0) {
            $this->info('All wallet balances match the ledger.');

            return self::SUCCESS;
        }

        $this->warn("{$mismatches} wallet(s) mismatched.");

        return $this->option('fix') ? self::SUCCESS : self::FAILURE;
    }
}
