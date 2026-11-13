<?php

use App\Enums\ConnectorType;
use App\Enums\VehicleType;
use App\Models\Vehicle;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Garasi')] class extends Component
{
    public string $name = '';

    public string $type = 'mobil';

    public string $brand = '';

    public string $model = '';

    public string $plateNumber = '';

    public ?float $batteryCapacityKwh = null;

    public string $connectorType = 'ccs2';

    /**
     * @return Collection<int, Vehicle>
     */
    #[Computed]
    public function vehicles(): Collection
    {
        return auth()->user()->vehicles()->orderByDesc('is_primary')->orderBy('id')->get();
    }

    public function add(): void
    {
        abort_unless(auth()->user()?->isDriver(), 403);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', Rule::enum(VehicleType::class)],
            'brand' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'plateNumber' => ['nullable', 'string', 'max:20'],
            'batteryCapacityKwh' => ['required', 'numeric', 'min:0.5', 'max:200'],
            'connectorType' => ['required', 'string', Rule::enum(ConnectorType::class)],
        ]);

        $isFirst = auth()->user()->vehicles()->count() === 0;

        auth()->user()->vehicles()->create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'brand' => $validated['brand'] ?: null,
            'model' => $validated['model'] ?: null,
            'plate_number' => $validated['plateNumber'] ?: null,
            'battery_capacity_kwh' => $validated['batteryCapacityKwh'],
            'connector_type' => $validated['connectorType'],
            'is_primary' => $isFirst,
        ]);

        $this->reset(['name', 'brand', 'model', 'plateNumber', 'batteryCapacityKwh']);
        unset($this->vehicles);

        Flux::toast(variant: 'success', text: 'Kendaraan ditambahkan.');
    }

    public function remove(int $vehicleId): void
    {
        abort_unless(auth()->user()?->isDriver(), 403);

        $vehicle = auth()->user()->vehicles()->find($vehicleId);

        abort_unless($vehicle !== null, 403);

        DB::transaction(function () use ($vehicle): void {
            $wasPrimary = $vehicle->is_primary;
            $vehicle->delete();

            if ($wasPrimary) {
                auth()->user()->vehicles()->orderBy('id')->first()?->forceFill(['is_primary' => true])->save();
            }
        });

        unset($this->vehicles);

        Flux::toast(variant: 'success', text: 'Kendaraan dihapus.');
    }

    public function makePrimary(int $vehicleId): void
    {
        abort_unless(auth()->user()?->isDriver(), 403);

        $vehicle = auth()->user()->vehicles()->find($vehicleId);

        abort_unless($vehicle !== null, 403);

        DB::transaction(function () use ($vehicle): void {
            auth()->user()->vehicles()->update(['is_primary' => false]);
            $vehicle->forceFill(['is_primary' => true])->save();
        });

        unset($this->vehicles);

        Flux::toast(variant: 'success', text: 'Kendaraan utama diperbarui.');
    }
}; ?>

<section class="mx-auto w-full max-w-4xl space-y-6">
    <div>
        <flux:heading size="xl">Garasi</flux:heading>
        <flux:subheading>Kelola kendaraan listrik yang akan diisi dayanya.</flux:subheading>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <flux:card class="space-y-3">
            <flux:heading size="lg">Kendaraan Saya</flux:heading>

            @forelse ($this->vehicles as $vehicle)
                <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-semibold">{{ $vehicle->name }}</p>
                            <p class="text-sm text-zinc-500">
                                {{ $vehicle->type->label() }} · {{ $vehicle->connector_type?->label() ?? 'Universal' }}
                                · {{ number_format((float) $vehicle->battery_capacity_kwh, 1, ',', '.') }} kWh
                            </p>
                            @if ($vehicle->plate_number)
                                <p class="text-xs text-zinc-500">{{ $vehicle->plate_number }}</p>
                            @endif
                        </div>
                        @if ($vehicle->is_primary)
                            <flux:badge color="emerald">Utama</flux:badge>
                        @endif
                    </div>

                    <div class="mt-3 flex gap-2">
                        @unless ($vehicle->is_primary)
                            <flux:button size="sm" wire:click="makePrimary({{ $vehicle->id }})">Jadikan Utama</flux:button>
                        @endunless
                        <flux:button size="sm" variant="danger" wire:click="remove({{ $vehicle->id }})">Hapus</flux:button>
                    </div>
                </div>
            @empty
                <p class="text-sm text-zinc-500">Belum ada kendaraan. Tambahkan lewat form di samping.</p>
            @endforelse
        </flux:card>

        <flux:card class="space-y-3">
            <flux:heading size="lg">Tambah Kendaraan</flux:heading>

            <flux:input wire:model="name" label="Nama" placeholder="Ioniq 5" />
            <flux:select wire:model="type" label="Tipe">
                <flux:select.option value="mobil">Mobil Listrik</flux:select.option>
                <flux:select.option value="motor">Motor Listrik</flux:select.option>
            </flux:select>
            <div class="grid grid-cols-2 gap-3">
                <flux:input wire:model="brand" label="Merek" placeholder="Hyundai" />
                <flux:input wire:model="model" label="Model" placeholder="Ioniq 5" />
            </div>
            <flux:input wire:model="plateNumber" label="Nomor Polisi" placeholder="AB 1234 CD" />
            <flux:input wire:model="batteryCapacityKwh" type="number" step="0.1" label="Kapasitas Baterai (kWh)" placeholder="72.6" />
            <flux:select wire:model="connectorType" label="Konektor">
                <flux:select.option value="ccs2">CCS2</flux:select.option>
                <flux:select.option value="type2">Type 2</flux:select.option>
                <flux:select.option value="chademo">CHAdeMO</flux:select.option>
                <flux:select.option value="ac_socket">Stopkontak AC</flux:select.option>
            </flux:select>

            <flux:button variant="primary" icon="plus" wire:click="add" class="w-full">Tambah</flux:button>
        </flux:card>
    </div>
</section>
