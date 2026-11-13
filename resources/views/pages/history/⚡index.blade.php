<?php

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Riwayat')] class extends Component
{
    use WithPagination;

    #[Computed]
    public function sessions(): LengthAwarePaginator
    {
        return auth()->user()->chargingSessions()->with(['station', 'charger'])->latest('id')->paginate(10);
    }
}; ?>

<section class="mx-auto w-full max-w-5xl space-y-6">
    <div>
        <flux:heading size="xl">Riwayat Pengisian</flux:heading>
        <flux:subheading>Semua sesi pengisian dan status pembayarannya.</flux:subheading>
    </div>

    <flux:card>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-left text-xs uppercase text-zinc-500">
                    <tr>
                        <th class="py-2">Tanggal</th>
                        <th class="py-2">Referensi</th>
                        <th class="py-2">SPKLU</th>
                        <th class="py-2 text-end">Energi</th>
                        <th class="py-2 text-end">Total</th>
                        <th class="py-2">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->sessions as $session)
                        <tr class="border-t border-zinc-100 dark:border-zinc-800">
                            <td class="py-2 whitespace-nowrap">{{ $session->created_at->format('d/m/Y H:i') }}</td>
                            <td class="py-2">
                                <a href="{{ $session->isRunning() ? route('charging.show', $session) : route('charging.receipt', $session) }}" wire:navigate class="font-mono text-emerald-600 hover:underline dark:text-emerald-400">
                                    {{ $session->reference }}
                                </a>
                            </td>
                            <td class="py-2">{{ $session->station->name }} · {{ $session->charger->code }}</td>
                            <td class="py-2 text-end tabular-nums">{{ number_format((float) $session->energy_kwh, 2, ',', '.') }} kWh</td>
                            <td class="py-2 text-end tabular-nums">Rp {{ number_format($session->total_cost, 0, ',', '.') }}</td>
                            <td class="py-2">
                                <div class="flex flex-wrap gap-1">
                                    <flux:badge :color="$session->payment_status->isPaid() ? 'emerald' : 'amber'">
                                        {{ $session->payment_status->label() }}
                                    </flux:badge>
                                    <flux:badge color="zinc">{{ $session->state->label() }}</flux:badge>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-zinc-500">Belum ada sesi pengisian.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $this->sessions->links() }}</div>
    </flux:card>
</section>
