<?php

use App\Enums\ChargerStatus;
use App\Enums\PaymentStatus;
use App\Enums\SessionState;
use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\Station;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Operator')] class extends Component
{
    public function mount(): void
    {
        abort_unless(auth()->user()->isOwner() || auth()->user()->isAdmin(), 403);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<Station>
     */
    protected function stationQuery()
    {
        $query = Station::query()->with('chargers.tariff');

        if (! auth()->user()->isAdmin()) {
            $query->where('owner_id', auth()->id());
        }

        return $query;
    }

    #[Computed]
    public function stations()
    {
        return $this->stationQuery()->orderBy('name')->get();
    }

    /**
     * @return array<string, int|float>
     */
    #[Computed]
    public function kpis(): array
    {
        $stationIds = $this->stations->pluck('id');
        $chargers = $this->stations->flatMap->chargers;

        $sessions = ChargingSession::query()->whereIn('station_id', $stationIds);

        return [
            'chargers' => $chargers->count(),
            'available' => $chargers->where('status', ChargerStatus::Available)->count(),
            'running' => (clone $sessions)->running()->count(),
            'energy_today' => (float) (clone $sessions)->whereDate('ended_at', today())->sum('energy_kwh'),
            'revenue_today' => (int) (clone $sessions)
                ->where('payment_status', PaymentStatus::Paid)
                ->whereDate('ended_at', today())
                ->sum('total_cost'),
            'unpaid' => (clone $sessions)->where('payment_status', PaymentStatus::Unpaid)->where('state', SessionState::Completed->value)->count(),
        ];
    }

    /**
     * @return \Illuminate\Support\Collection<int, string>
     */
    #[Computed]
    public function alerts()
    {
        $stationIds = $this->stations->pluck('id');

        $alerts = collect();

        $offline = $this->stations
            ->flatMap->chargers
            ->filter(fn (Charger $charger): bool => in_array($charger->status, [ChargerStatus::Offline, ChargerStatus::Maintenance], true));

        foreach ($offline as $charger) {
            $alerts->push("Charger {$charger->code} berstatus {$charger->status->label()}.");
        }

        $unpaid = $this->kpis['unpaid'];

        if ($unpaid > 0) {
            $alerts->push("{$unpaid} sesi belum dibayar.");
        }

        $stuck = ChargingSession::query()
            ->whereIn('station_id', $stationIds)
            ->running()
            ->where('started_at', '<', now()->subHours(2))
            ->count();

        if ($stuck > 0) {
            $alerts->push("{$stuck} sesi berjalan lebih dari 2 jam.");
        }

        return $alerts;
    }

    #[Computed]
    public function recentSessions()
    {
        return ChargingSession::query()
            ->whereIn('station_id', $this->stations->pluck('id'))
            ->with(['station', 'charger'])
            ->latest('id')
            ->limit(10)
            ->get();
    }
}; ?>

<section class="mx-auto w-full max-w-6xl space-y-6">
    <div>
        <flux:heading size="xl">Dashboard Operator</flux:heading>
        <flux:subheading>Pantau charger, energi, dan pendapatan SPKLU.</flux:subheading>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
        <x-stat-card label="Charger" :value="$this->kpis['chargers']" icon="bolt" />
        <x-stat-card label="Tersedia" :value="$this->kpis['available']" icon="check-circle" tone="emerald" />
        <x-stat-card label="Sesi Aktif" :value="$this->kpis['running']" icon="play" />
        <x-stat-card label="Energi Hari Ini" :value="number_format($this->kpis['energy_today'], 1, ',', '.').' kWh'" icon="battery-50" />
        <x-stat-card label="Pendapatan Hari Ini" :value="'Rp '.number_format($this->kpis['revenue_today'], 0, ',', '.')" icon="banknotes" tone="emerald" />
        <x-stat-card label="Belum Dibayar" :value="$this->kpis['unpaid']" icon="exclamation-triangle" tone="amber" />
    </div>

    @if ($this->alerts->isNotEmpty())
        <flux:card class="space-y-2">
            <flux:heading size="lg">Alert</flux:heading>
            @foreach ($this->alerts as $alert)
                <flux:callout variant="warning" icon="exclamation-triangle">{{ $alert }}</flux:callout>
            @endforeach
        </flux:card>
    @endif

    <flux:card class="space-y-3">
        <flux:heading size="lg">SPKLU</flux:heading>
        <div class="grid gap-3 sm:grid-cols-2">
            @forelse ($this->stations as $station)
                <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                    <div class="flex items-center justify-between gap-2">
                        <p class="font-semibold">{{ $station->name }}</p>
                        <flux:badge :color="$station->status === \App\Enums\StationStatus::Active ? 'emerald' : 'zinc'">
                            {{ $station->status->label() }}
                        </flux:badge>
                    </div>
                    <div class="mt-2 space-y-1 text-sm text-zinc-500">
                        <flux:badge class="mb-1" size="sm">{{ $station->brand }}</flux:badge>
                        <p>{{ $station->address }}</p>
                        <p>{{ collect([$station->city, $station->province, $station->postal_code])->filter()->join(' · ') }}</p>
                        <p>{{ $station->operating_hours }} · {{ $station->chargers->count() }} charger</p>
                    </div>
                </div>
            @empty
                <p class="text-sm text-zinc-500">Belum ada SPKLU.</p>
            @endforelse
        </div>
    </flux:card>

    <flux:card class="space-y-3">
        <flux:heading size="lg">Charger</flux:heading>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-left text-xs uppercase text-zinc-500">
                    <tr>
                        <th class="py-2">SPKLU</th>
                        <th class="py-2">Kode</th>
                        <th class="py-2">Tipe</th>
                        <th class="py-2 text-end">Daya</th>
                        <th class="py-2">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->stations as $station)
                        @foreach ($station->chargers as $charger)
                            <tr class="border-t border-zinc-100 dark:border-zinc-800">
                                <td class="py-2">{{ $station->name }}</td>
                                <td class="py-2 font-mono">{{ $charger->code }}</td>
                                <td class="py-2">{{ $charger->tariff->charger_type->label() }}</td>
                                <td class="py-2 text-end tabular-nums">{{ number_format((float) $charger->power_kw, 1, ',', '.') }} kW</td>
                                <td class="py-2">
                                    <flux:badge :color="$charger->status === ChargerStatus::Available ? 'emerald' : 'zinc'">
                                        {{ $charger->status->label() }}
                                    </flux:badge>
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </flux:card>

    <flux:card class="space-y-3">
        <flux:heading size="lg">Sesi Terakhir</flux:heading>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-left text-xs uppercase text-zinc-500">
                    <tr>
                        <th class="py-2">Referensi</th>
                        <th class="py-2">SPKLU</th>
                        <th class="py-2 text-end">Energi</th>
                        <th class="py-2 text-end">Total</th>
                        <th class="py-2">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->recentSessions as $session)
                        <tr class="border-t border-zinc-100 dark:border-zinc-800">
                            <td class="py-2 font-mono">{{ $session->reference }}</td>
                            <td class="py-2">{{ $session->station->name }} · {{ $session->charger->code }}</td>
                            <td class="py-2 text-end tabular-nums">{{ number_format((float) $session->energy_kwh, 2, ',', '.') }} kWh</td>
                            <td class="py-2 text-end tabular-nums">Rp {{ number_format($session->total_cost, 0, ',', '.') }}</td>
                            <td class="py-2">
                                <flux:badge :color="$session->payment_status->isPaid() ? 'emerald' : 'amber'">
                                    {{ $session->payment_status->label() }}
                                </flux:badge>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-4 text-center text-zinc-500">Belum ada sesi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </flux:card>
</section>
