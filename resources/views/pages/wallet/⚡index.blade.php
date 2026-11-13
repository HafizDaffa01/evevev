<?php

use App\Actions\Wallet\PurchaseTokenPack;
use App\Enums\TopupStatus;
use App\Models\TokenPack;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Dompet Token')] class extends Component
{
    public ?int $selectedPackId = null;

    public string $paymentMethod = 'qris';

    public string $idempotencyKey = '';

    public function mount(): void
    {
        $this->idempotencyKey = (string) Str::uuid();
    }

    #[Computed]
    public function wallet(): Wallet
    {
        return Wallet::forUser(auth()->user());
    }

    /**
     * @return Collection<int, TokenPack>
     */
    #[Computed]
    public function packs(): Collection
    {
        return TokenPack::query()->active()->orderBy('sort_order')->get();
    }

    /**
     * @return Collection<int, WalletTransaction>
     */
    #[Computed]
    public function recentTransactions(): Collection
    {
        return $this->wallet->transactions()->limit(10)->get();
    }

    #[Computed]
    public function transactionCount(): int
    {
        return $this->wallet->transactions()->count();
    }

    #[Computed]
    public function paidTopupCount(): int
    {
        return auth()->user()->topups()->where('status', TopupStatus::Paid)->count();
    }

    public function purchase(): void
    {
        abort_unless(auth()->user()?->isDriver(), 403);

        $this->validate([
            'selectedPackId' => ['required', 'integer'],
            'paymentMethod' => ['required', 'in:qris,ewallet'],
        ]);

        $pack = TokenPack::query()->active()->findOrFail($this->selectedPackId);

        $topup = (new PurchaseTokenPack)->handle(auth()->user(), $pack, $this->paymentMethod, $this->idempotencyKey);

        $this->selectedPackId = null;
        $this->idempotencyKey = (string) Str::uuid();

        unset(
            $this->wallet,
            $this->packs,
            $this->recentTransactions,
            $this->transactionCount,
            $this->paidTopupCount,
        );

        $this->dispatch('receipt-printed', receipt: [
            'title' => 'STRUK TOP UP',
            'reference' => $topup->reference,
            'lines' => [
                ['label' => 'Paket', 'value' => $pack->name],
                ['label' => 'Token', 'value' => number_format((float) $topup->tokens_granted, 2, ',', '.').' kWh'],
                ['label' => 'Harga', 'value' => 'Rp '.number_format($topup->amount_idr, 0, ',', '.')],
                ['label' => 'Metode', 'value' => strtoupper($topup->payment_method ?? '-')],
                ['label' => 'Saldo token', 'value' => number_format((float) $this->wallet->balance_kwh, 2, ',', '.').' kWh'],
            ],
            'total' => 'Rp '.number_format($topup->amount_idr, 0, ',', '.'),
            'status' => 'LUNAS',
            'footer' => 'Simulasi SPKLU · terima kasih',
        ]);
    }
}; ?>

<section class="mx-auto w-full max-w-4xl space-y-6">
    <div>
        <flux:heading size="xl">Dompet Token</flux:heading>
        <flux:subheading>Beli token kWh dengan pembayaran simulasi.</flux:subheading>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat-card label="Saldo" :value="number_format((float) $this->wallet->balance_kwh, 2, ',', '.').' kWh'" icon="wallet" tone="emerald" />
        <x-stat-card label="Total Top Up" :value="$this->paidTopupCount" icon="arrow-down-tray" />
        <x-stat-card label="Transaksi Wallet" :value="$this->transactionCount" icon="list-bullet" />
    </div>

    <flux:card class="space-y-4">
        <flux:heading size="lg">Pilih Paket</flux:heading>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($this->packs as $pack)
                <button
                    type="button"
                    wire:click="$set('selectedPackId', {{ $pack->id }})"
                    @class([
                        'rounded-xl border p-4 text-left transition',
                        'border-emerald-500 bg-emerald-50 dark:bg-emerald-950/30' => $selectedPackId === $pack->id,
                        'border-zinc-200 hover:border-emerald-400 dark:border-zinc-700' => $selectedPackId !== $pack->id,
                    ])
                >
                    <p class="font-semibold">{{ $pack->name }}</p>
                    <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($pack->total_kwh, 0, ',', '.') }} kWh</p>
                    <p class="mt-1 text-sm text-zinc-500">Rp {{ number_format($pack->price_idr, 0, ',', '.') }}</p>
                    @if ((float) $pack->bonus_kwh > 0)
                        <flux:badge color="emerald" class="mt-2">+{{ number_format((float) $pack->bonus_kwh, 0, ',', '.') }} kWh bonus</flux:badge>
                    @endif
                </button>
            @endforeach
        </div>

        <flux:field>
            <flux:label>Metode Pembayaran (simulasi)</flux:label>
            <flux:select wire:model="paymentMethod">
                <flux:select.option value="qris">QRIS</flux:select.option>
                <flux:select.option value="ewallet">E-Wallet</flux:select.option>
            </flux:select>
        </flux:field>

        <flux:button variant="primary" icon="credit-card" wire:click="purchase" wire:loading.attr="disabled" wire:target="purchase" class="w-full">
            Bayar (Simulasi)
        </flux:button>
        @error('selectedPackId') <flux:error>{{ $message }}</flux:error> @enderror
    </flux:card>

    <flux:card class="space-y-3">
        <flux:heading size="lg">Riwayat Wallet</flux:heading>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-left text-xs uppercase text-zinc-500">
                    <tr>
                        <th class="py-2">Tanggal</th>
                        <th class="py-2">Tipe</th>
                        <th class="py-2 text-end">Jumlah</th>
                        <th class="py-2 text-end">Saldo</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->recentTransactions as $transaction)
                        <tr class="border-t border-zinc-100 dark:border-zinc-800">
                            <td class="py-2">{{ $transaction->created_at->format('d/m/Y H:i') }}</td>
                            <td class="py-2">{{ $transaction->type->label() }}</td>
                            <td class="py-2 text-end tabular-nums">{{ number_format((float) $transaction->amount_kwh, 2, ',', '.') }} kWh</td>
                            <td class="py-2 text-end tabular-nums">{{ number_format((float) $transaction->balance_after, 2, ',', '.') }} kWh</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-4 text-center text-zinc-500">Belum ada transaksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </flux:card>
</section>
