<?php

use App\Actions\Charging\EembcSimulator;
use App\Actions\Charging\StartChargingSession;
use App\Enums\ChargerStatus;
use App\Models\Charger;
use App\Models\Vehicle;
use App\Models\Wallet;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Isi Daya')] class extends Component
{
    public ?int $chargerId = null;

    public ?int $vehicleId = null;

    public int $targetSoc = 100;

    public int $simulationSpeed = 1;

    public function mount(): void
    {
        /** @var \App\Models\User $user */
        $user = auth()->user();

        $this->vehicleId = $user->vehicles()->primary()->value('id')
            ?? $user->vehicles()->value('id');

        $this->chargerId = $this->availableChargers()->first()?->id;
    }

    /**
     * @return Collection<int, Charger>
     */
    #[Computed]
    public function chargers(): Collection
    {
        return Charger::query()
            ->with(['station', 'tariff'])
            ->whereIn('station_id', \App\Models\Station::query()->active()->select('id'))
            ->orderBy('station_id')
            ->orderBy('code')
            ->get();
    }

    /**
     * @return Collection<int, Charger>
     */
    #[Computed]
    public function availableChargers(): Collection
    {
        return $this->chargers->filter(
            fn (Charger $charger): bool => $charger->status === ChargerStatus::Available,
        )->values();
    }

    /**
     * @return Collection<int, Vehicle>
     */
    #[Computed]
    public function vehicles(): Collection
    {
        /** @var \App\Models\User $user */
        $user = auth()->user();

        return $user->vehicles()->orderByDesc('is_primary')->get();
    }

    #[Computed]
    public function balanceKwh(): float
    {
        return (float) \App\Models\Wallet::forUser(auth()->user())->balance_kwh;
    }

    public function start(): void
    {
        abort_unless(auth()->user()?->isDriver(), 403);

        /** @var \App\Models\User $user */
        $user = auth()->user();

        $this->validate([
            'chargerId' => ['required', 'integer'],
            'vehicleId' => ['required', 'integer'],
            'targetSoc' => ['required', 'integer', 'in:80,90,100'],
            'simulationSpeed' => ['required', 'integer', 'in:1,60'],
        ]);

        $charger = Charger::query()->findOrFail($this->chargerId);
        $vehicle = $user->vehicles()->findOrFail($this->vehicleId);

        try {
            $session = (new StartChargingSession)->handle(
                $user,
                $charger,
                $vehicle,
                $this->targetSoc,
                $this->simulationSpeed,
            );
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                Flux::toast(variant: 'danger', text: implode(' ', $messages));
            }

            return;
        }

        $session->loadMissing(['station', 'charger', 'vehicle']);

        $batteryKwh = (float) ($session->vehicle?->battery_capacity_kwh ?? EembcSimulator::DEFAULT_BATTERY_KWH);
        $estimatedEnergy = max(0.0, $batteryKwh * ((float) $session->target_soc - EembcSimulator::START_SOC) / 100);
        $estimatedCost = (int) round($estimatedEnergy * (float) $session->price_per_kwh) + $session->service_fee;
        $estimatedTokens = $session->requiredTokensFor($estimatedEnergy);
        $balance = (float) Wallet::forUser($user)->balance_kwh;

        session()->flash('receipt', [
            'title' => 'STRUK PENGISIAN',
            'reference' => $session->reference,
            'lines' => [
                ['label' => 'SPKLU', 'value' => $session->station->name],
                ['label' => 'Charger', 'value' => $session->charger->code],
                ['label' => 'Kendaraan', 'value' => $session->vehicle?->name ?? '-'],
                ['label' => 'Target SoC', 'value' => $session->target_soc.'%'],
                ['label' => 'Estimasi energi', 'value' => number_format($estimatedEnergy, 2, ',', '.').' kWh'],
                ['label' => 'Tarif', 'value' => 'Rp '.number_format((float) $session->price_per_kwh, 2, ',', '.').'/kWh'],
                ['label' => 'Service fee', 'value' => 'Rp '.number_format($session->service_fee, 0, ',', '.')],
                ['label' => 'Token', 'value' => number_format($estimatedTokens, 2, ',', '.').' kWh'],
                ['label' => 'Saldo token', 'value' => number_format($balance, 2, ',', '.').' kWh'],
            ],
            'total' => 'Rp '.number_format($estimatedCost, 0, ',', '.'),
            'status' => 'LUNAS',
            'footer' => 'Simulasi SPKLU · pembayaran final dihitung saat sesi berhenti',
        ]);

        $this->redirect(route('charging.show', $session), navigate: true);
    }
}; ?>

<section class="mx-auto w-full max-w-5xl space-y-6">
    <div class="flex flex-col gap-2">
        <flux:heading size="xl">Mulai Pengisian Daya</flux:heading>
        <flux:subheading>Pilih titik SPKLU, kendaraan, dan kecepatan simulasi.</flux:subheading>
    </div>

    @if ($this->vehicles->isEmpty())
        <flux:callout variant="warning" icon="exclamation-triangle" heading="Kendaraan belum terdaftar">
            Tambahkan kendaraan dulu agar kapasitas baterai dan konektor bisa disimulasikan.
            <x-slot name="actions">
                <flux:button :href="route('garage.index')" wire:navigate>Ke Garasi</flux:button>
            </x-slot>
        </flux:callout>
    @else
        <div class="grid gap-4 lg:grid-cols-3">
            <flux:card class="space-y-4 lg:col-span-2">
                <flux:heading size="lg">Titik SPKLU</flux:heading>

                @forelse ($this->chargers->groupBy('station.name') as $stationName => $stationChargers)
                    <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="font-semibold text-zinc-900 dark:text-white">{{ $stationName }}</p>
                                <p class="text-sm text-zinc-500">
                                    {{ $stationChargers->first()->station->city }} · {{ $stationChargers->first()->station->operating_hours }}
                                </p>
                            </div>
                            <flux:badge color="emerald">{{ $stationChargers->first()->station->brand }}</flux:badge>
                        </div>

                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            @foreach ($stationChargers as $charger)
                                <button
                                    type="button"
                                    wire:click="$set('chargerId', {{ $charger->id }})"
                                    @class([
                                        'rounded-xl border p-4 text-left transition',
                                        'border-emerald-500 bg-emerald-50 dark:bg-emerald-950/30' => $chargerId === $charger->id,
                                        'border-zinc-200 hover:border-emerald-400 dark:border-zinc-700' => $chargerId !== $charger->id,
                                        'opacity-60' => $charger->status !== \App\Enums\ChargerStatus::Available,
                                    ])
                                    @disabled($charger->status !== \App\Enums\ChargerStatus::Available)
                                >
                                    <div class="flex items-center justify-between">
                                        <span class="font-mono font-semibold">{{ $charger->code }}</span>
                                        <flux:badge :color="$charger->status === \App\Enums\ChargerStatus::Available ? 'emerald' : 'zinc'" size="sm">
                                            {{ $charger->status->label() }}
                                        </flux:badge>
                                    </div>
                                    <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">
                                        {{ $charger->tariff->charger_type->label() }} · {{ number_format((float) $charger->power_kw, 1, ',', '.') }} kW
                                        · {{ $charger->connector_type->label() }}
                                    </p>
                                    <p class="mt-1 text-xs text-zinc-500">
                                        Rp {{ number_format((float) $charger->tariff->energy_price_per_kwh, 2, ',', '.') }}/kWh
                                        + fee Rp {{ number_format($charger->tariff->service_fee, 0, ',', '.') }}
                                    </p>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <flux:callout variant="warning" icon="exclamation-triangle" heading="Belum ada SPKLU aktif" />
                @endforelse
            </flux:card>

            <flux:card class="space-y-4">
                <flux:heading size="lg">Pengaturan Sesi</flux:heading>

                <flux:field>
                    <flux:label>Kendaraan</flux:label>
                    <flux:select wire:model="vehicleId">
                        @foreach ($this->vehicles as $vehicle)
                            <flux:select.option :value="$vehicle->id">
                                {{ $vehicle->name }} ({{ $vehicle->connector_type?->label() ?? 'Universal' }})
                            </flux:select.option>
                        @endforeach
                    </flux:select>
                </flux:field>

                <flux:field>
                    <flux:label>Target Baterai (SoC)</flux:label>
                    <flux:select wire:model="targetSoc">
                        <flux:select.option value="80">80%</flux:select.option>
                        <flux:select.option value="90">90%</flux:select.option>
                        <flux:select.option value="100">100%</flux:select.option>
                    </flux:select>
                </flux:field>

                <flux:field>
                    <flux:label>Kecepatan Simulasi</flux:label>
                    <flux:select wire:model="simulationSpeed">
                        <flux:select.option value="1">1× (waktu nyata)</flux:select.option>
                        <flux:select.option value="60">60× (demo cepat)</flux:select.option>
                    </flux:select>
                </flux:field>

                <flux:callout variant="info" icon="information-circle">
                    Saldo token:
                    <strong>{{ number_format($this->balanceKwh, 2, ',', '.') }} kWh</strong>
                </flux:callout>

                <flux:button variant="primary" icon="bolt" wire:click="start" wire:loading.attr="disabled" wire:target="start" class="w-full">
                    Mulai Pengisian
                </flux:button>

                @error('chargerId') <flux:error>{{ $message }}</flux:error> @enderror
                @error('vehicleId') <flux:error>{{ $message }}</flux:error> @enderror
            </flux:card>
        </div>
    @endif
</section>
