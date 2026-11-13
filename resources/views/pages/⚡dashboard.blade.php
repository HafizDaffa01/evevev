<?php

use App\Enums\PaymentStatus;
use App\Enums\SessionState;
use App\Models\ChargingSession;
use App\Models\Vehicle;
use App\Models\Wallet;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Dashboard')] class extends Component
{
    #[Computed]
    public function wallet(): Wallet
    {
        return Wallet::forUser(auth()->user());
    }

    #[Computed]
    public function activeSession(): ?ChargingSession
    {
        return auth()->user()->chargingSessions()
            ->with(['station', 'charger'])
            ->running()
            ->latest('id')
            ->first();
    }

    #[Computed]
    public function recentSessions()
    {
        return auth()->user()->chargingSessions()->with(['station', 'charger'])->latest('id')->limit(5)->get();
    }

    #[Computed]
    public function primaryVehicle(): ?Vehicle
    {
        return auth()->user()->vehicles()->orderByDesc('is_primary')->first();
    }

    #[Computed]
    public function sessionCount(): int
    {
        return auth()->user()->chargingSessions()->count();
    }

    #[Computed]
    public function unpaidSessionCount(): int
    {
        return auth()->user()->chargingSessions()
            ->where('payment_status', PaymentStatus::Unpaid)
            ->where('state', SessionState::Completed->value)
            ->count();
    }
}; ?>

<section class="mx-auto w-full max-w-5xl space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <flux:heading size="xl">Halo, {{ auth()->user()->name }}</flux:heading>
            <flux:subheading>Ringkasan sesi pengisian dan saldo token Anda.</flux:subheading>
        </div>
        <flux:button variant="primary" icon="bolt" :href="route('stations.index')" wire:navigate>
            Mulai Isi Daya
        </flux:button>
    </div>

    @if ($this->activeSession)
        <flux:callout variant="success" icon="bolt" heading="Ada sesi pengisian berjalan">
            {{ $this->activeSession->charger->code }} di {{ $this->activeSession->station->name }}.
            <x-slot name="actions">
                <flux:button :href="route('charging.show', $this->activeSession)" wire:navigate>
                    Lihat Sesi
                </flux:button>
            </x-slot>
        </flux:callout>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card label="Saldo Token" :value="number_format((float) $this->wallet->balance_kwh, 2, ',', '.').' kWh'" icon="wallet" tone="emerald" />
        <x-stat-card label="Kendaraan" :value="$this->primaryVehicle?->name ?? 'Belum ada'" :hint="$this->primaryVehicle?->connector_type?->label()" icon="truck" />
        <x-stat-card label="Total Sesi" :value="$this->sessionCount" icon="clock" />
        <x-stat-card label="Sesi Belum Dibayar" :value="$this->unpaidSessionCount" icon="exclamation-triangle" tone="amber" />
    </div>

    <flux:card class="space-y-4">
        <div class="flex items-center justify-between">
            <flux:heading size="lg">Sesi Terakhir</flux:heading>
            <flux:button size="sm" variant="ghost" :href="route('history.index')" wire:navigate>Lihat semua</flux:button>
        </div>

        @forelse ($this->recentSessions as $session)
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-100 pb-3 last:border-0 last:pb-0 dark:border-zinc-800">
                <div>
                    <p class="font-mono text-sm font-semibold">{{ $session->reference }}</p>
                    <p class="text-xs text-zinc-500">{{ $session->station->name }} · {{ $session->charger->code }}</p>
                </div>
                <div class="text-end">
                    <p class="text-sm font-semibold tabular-nums">{{ number_format((float) $session->energy_kwh, 2, ',', '.') }} kWh</p>
                    <p class="text-xs text-zinc-500">Rp {{ number_format($session->total_cost, 0, ',', '.') }}</p>
                </div>
                <flux:badge :color="$session->payment_status->isPaid() ? 'emerald' : 'amber'">
                    {{ $session->payment_status->label() }}
                </flux:badge>
            </div>
        @empty
            <p class="text-sm text-zinc-500">Belum ada sesi. Mulai pengisian pertama Anda.</p>
        @endforelse
    </flux:card>
</section>
