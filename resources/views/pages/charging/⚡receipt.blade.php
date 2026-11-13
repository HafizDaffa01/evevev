<?php

use App\Actions\Charging\SettleChargingSession;
use App\Enums\PaymentStatus;
use App\Exceptions\InsufficientWalletBalance;
use App\Models\ChargingSession;
use Flux\Flux;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Struk Pengisian')] class extends Component
{
    public ChargingSession $session;

    public function mount(ChargingSession $session): void
    {
        abort_unless($session->user_id === auth()->id(), 403);

        $session->loadMissing(['station', 'charger']);

        $this->session = $session;

        if ($session->isRunning()) {
            $this->redirect(route('charging.show', $session), navigate: true);
        }
    }

    public function settle(): void
    {
        abort_unless(auth()->user()?->isDriver(), 403);

        try {
            $this->session = (new SettleChargingSession)->handle($this->session);
        } catch (InsufficientWalletBalance $exception) {
            Flux::toast(variant: 'danger', text: $exception->getMessage());

            return;
        } catch (ValidationException $exception) {
            Flux::toast(variant: 'warning', text: $exception->getMessage());
            $this->session->refresh();

            return;
        }

        Flux::toast(variant: 'success', text: 'Pembayaran berhasil (simulasi).');
    }
}; ?>

<section class="mx-auto w-full max-w-2xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">Struk Digital</flux:heading>
            <flux:subheading>Simulasi transaksi SPKLU</flux:subheading>
        </div>
        <flux:badge :color="$session->payment_status === PaymentStatus::Paid ? 'emerald' : 'amber'">
            {{ $session->payment_status->label() }}
        </flux:badge>
    </div>

    <flux:card class="space-y-4">
        <div class="flex items-center justify-between border-b border-zinc-200 pb-4 dark:border-zinc-700">
            <div>
                <p class="text-xs uppercase tracking-wide text-zinc-500">No. Transaksi</p>
                <p class="font-mono font-semibold">{{ $session->reference }}</p>
            </div>
            <div class="text-end">
                <p class="text-xs uppercase tracking-wide text-zinc-500">Metode Bayar</p>
                <p class="font-semibold">QRIS / E-Wallet (simulasi)</p>
            </div>
        </div>

        <div class="space-y-2 text-sm">
            <div class="flex justify-between">
                <span class="text-zinc-500">SPKLU</span>
                <span class="font-medium">{{ $session->station->name }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-zinc-500">Charger</span>
                <span class="font-medium">{{ $session->charger->code }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-zinc-500">Energi tersalurkan</span>
                <span class="tabular-nums">{{ number_format((float) $session->energy_kwh, 2, ',', '.') }} kWh</span>
            </div>
            <div class="flex justify-between">
                <span class="text-zinc-500">Tarif per kWh</span>
                <span class="tabular-nums">Rp {{ number_format((float) $session->price_per_kwh, 2, ',', '.') }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-zinc-500">Biaya energi</span>
                <span class="tabular-nums">Rp {{ number_format($session->cost_energy, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-zinc-500">Service fee</span>
                <span class="tabular-nums">Rp {{ number_format($session->cost_service, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="flex items-center justify-between border-t border-zinc-200 pt-4 dark:border-zinc-700">
            <span class="font-semibold">{{ $session->payment_status === PaymentStatus::Paid ? 'Total Dibayar' : 'Total Tagihan' }}</span>
            <span class="text-xl font-bold tabular-nums">Rp {{ number_format($session->total_cost, 0, ',', '.') }}</span>
        </div>

        <div class="rounded-xl bg-zinc-50 p-3 text-xs text-zinc-500 dark:bg-zinc-800">
            Token terpotong: {{ number_format((float) $session->tokens_deducted, 4, ',', '.') }} kWh ·
            {{ number_format($session->requiredTokens(), 4, ',', '.') }} kWh dibutuhkan.
        </div>

        @if ($session->payment_status !== PaymentStatus::Paid)
            <div class="flex flex-col gap-2 sm:flex-row">
                <flux:button variant="primary" wire:click="settle" wire:loading.attr="disabled" wire:target="settle" class="flex-1">
                    Bayar Sekarang
                </flux:button>
                <flux:button :href="route('wallet.index')" wire:navigate class="flex-1">
                    Top Up Token
                </flux:button>
            </div>
        @endif

        <div class="flex flex-col gap-2 sm:flex-row">
            <flux:button :href="route('stations.index')" wire:navigate class="flex-1" icon="bolt">
                Isi Daya Lagi
            </flux:button>
            <flux:button :href="route('history.index')" wire:navigate class="flex-1" icon="clock">
                Riwayat
            </flux:button>
        </div>
    </flux:card>
</section>