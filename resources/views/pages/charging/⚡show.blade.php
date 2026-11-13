<?php

use App\Actions\Charging\EembcSimulator;
use App\Actions\Charging\StopChargingSession;
use App\Actions\Charging\ChargingReadings;
use App\Models\ChargingSession;
use App\Models\Wallet;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Pengisian Berlangsung')] class extends Component {
    public ChargingSession $session;

    public function mount(ChargingSession $session): void
    {
        abort_unless($session->user_id === auth()->id(), 403);

        if (! $session->isRunning()) {
            $this->redirect(route('charging.receipt', $session), navigate: true);

            return;
        }

        $session->loadMissing(['station', 'charger.tariff', 'vehicle']);

        $this->session = $session;

        if ($receipt = session('receipt')) {
            $this->dispatch('receipt-printed', receipt: $receipt);
        }
    }

    #[Computed]
    public function readings(): ChargingReadings
    {
        return (new EembcSimulator)->readingsFor($this->session);
    }

    #[Computed]
    public function balanceKwh(): float
    {
        return (float) Wallet::forUser(auth()->user())->balance_kwh;
    }

    #[Computed]
    public function estimatedCost(): int
    {
        return (int) round($this->readings->energyKwh * (float) $this->session->price_per_kwh)
            + $this->session->service_fee;
    }

    #[Computed]
    public function requiredTokens(): float
    {
        return $this->session->requiredTokensFor($this->readings->energyKwh);
    }

    /**
     * Energy one more poll would add, used as a safety margin before stopping.
     */
    #[Computed]
    public function nextTickKwh(): float
    {
        return max(0.0, (float) $this->session->charger->power_kw)
            * max(1, $this->session->simulation_speed)
            / 3600;
    }

    #[Computed]
    public function durationLabel(): string
    {
        $seconds = $this->readings->elapsedSeconds;

        return sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
    }

    public function tick(): void
    {
        if (! $this->session->isRunning()) {
            $this->redirect(route('charging.receipt', $this->session), navigate: true);

            return;
        }

        // Readings are derived from time, so polling never has to write a row.
        $readings = (new EembcSimulator)->readingsFor($this->session);

        $targetReached = $readings->soc >= (float) $this->session->target_soc;

        // Stop before the wallet can no longer cover the final bill. Two polls of
        // margin absorb the time between this check and StopChargingSession.
        $walletExhausted = $this->session->requiredTokensFor(
            $readings->energyKwh + $this->nextTickKwh * 2,
        ) >= $this->balanceKwh;

        if ($targetReached || $walletExhausted) {
            try {
                (new StopChargingSession)->handle($this->session);
            } catch (\Illuminate\Validation\ValidationException) {
                // Another tab or the scheduler already finalized it.
            }

            $this->redirect(route('charging.receipt', $this->session), navigate: true);
        }
    }

    public function stop(): void
    {
        try {
            (new StopChargingSession)->handle($this->session);
        } catch (\Illuminate\Validation\ValidationException) {
            // Another tab already stopped it; the receipt is the source of truth.
        }

        $this->redirect(route('charging.receipt', $this->session), navigate: true);
    }
}; ?>

<section class="mx-auto w-full max-w-3xl space-y-6" wire:poll.1s="tick">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <span class="inline-flex size-2.5 animate-pulse rounded-full bg-emerald-500"></span>
            <span class="text-sm font-semibold uppercase tracking-wide text-emerald-600 dark:text-emerald-400">
                Online · EEMBC Active
            </span>
        </div>
        <flux:badge color="emerald">{{ $session->charger->code }}</flux:badge>
    </div>

    <flux:card class="space-y-6">
        <div class="flex flex-col items-center gap-2">
            <p class="text-sm text-zinc-500">{{ $session->station->name }}</p>
            <div class="relative grid size-56 place-items-center">
                <svg class="size-56 -rotate-90" viewBox="0 0 100 100" aria-hidden="true">
                    <circle cx="50" cy="50" r="44" fill="none" stroke-width="8" class="stroke-zinc-200 dark:stroke-zinc-700" />
                    <circle
                        cx="50" cy="50" r="44" fill="none" stroke-width="8" stroke-linecap="round"
                        class="stroke-emerald-500 transition-all duration-500"
                        stroke-dasharray="{{ 2 * M_PI * 44 }}"
                        stroke-dashoffset="{{ 2 * M_PI * 44 * (1 - $this->readings->soc / 100) }}"
                    />
                </svg>
                <div class="absolute flex flex-col items-center">
                    <span class="text-4xl font-bold tabular-nums text-zinc-900 dark:text-white">
                        {{ number_format($this->readings->soc, 0) }}%
                    </span>
                    <span class="text-xs uppercase tracking-wide text-zinc-500">Baterai</span>
                </div>
            </div>
            <p class="text-sm text-zinc-500">
                Target {{ $session->target_soc }}% · {{ $session->simulation_speed }}× simulasi
            </p>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-xl border border-zinc-200 p-3 text-center dark:border-zinc-700">
                <p class="text-xs uppercase text-zinc-500">Daya</p>
                <p class="mt-1 text-lg font-semibold tabular-nums">{{ number_format($this->readings->powerKw, 1, ',', '.') }} kW</p>
            </div>
            <div class="rounded-xl border border-zinc-200 p-3 text-center dark:border-zinc-700">
                <p class="text-xs uppercase text-zinc-500">Energi</p>
                <p class="mt-1 text-lg font-semibold tabular-nums">{{ number_format($this->readings->energyKwh, 2, ',', '.') }} kWh</p>
            </div>
            <div class="rounded-xl border border-zinc-200 p-3 text-center dark:border-zinc-700">
                <p class="text-xs uppercase text-zinc-500">Suhu</p>
                <p class="mt-1 text-lg font-semibold tabular-nums">{{ number_format($this->readings->temperatureCelsius, 1, ',', '.') }} °C</p>
            </div>
            <div class="rounded-xl border border-zinc-200 p-3 text-center dark:border-zinc-700">
                <p class="text-xs uppercase text-zinc-500">Durasi</p>
                <p class="mt-1 text-lg font-semibold tabular-nums">{{ $this->durationLabel }}</p>
            </div>
        </div>

        <div class="rounded-xl bg-zinc-50 p-4 dark:bg-zinc-800">
            <div class="flex items-center justify-between text-sm">
                <span class="text-zinc-500">Biaya berjalan</span>
                <span class="font-semibold tabular-nums text-zinc-900 dark:text-white">
                    Rp {{ number_format($this->estimatedCost, 0, ',', '.') }}
                </span>
            </div>
            <div class="mt-2 flex items-center justify-between text-sm">
                <span class="text-zinc-500">Saldo token</span>
                <span class="tabular-nums text-zinc-900 dark:text-white">
                    {{ number_format($this->balanceKwh, 2, ',', '.') }} kWh
                </span>
            </div>
            <div class="mt-2 flex items-center justify-between text-sm">
                <span class="text-zinc-500">Estimasi tagihan akhir</span>
                <span class="tabular-nums text-zinc-900 dark:text-white">
                    {{ number_format($this->requiredTokens, 2, ',', '.') }} kWh
                </span>
            </div>
        </div>

        <flux:button variant="danger" icon="stop" wire:click="stop" wire:loading.attr="disabled" wire:target="stop" class="w-full">
            Hentikan Pengisian
        </flux:button>
    </flux:card>
</section>
