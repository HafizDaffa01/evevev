# Animasi Struk Printer Mini — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menampilkan animasi struk keluar dari printer mini di tengah layar sebagai bukti pembayaran setelah top up token dan saat sesi charging dimulai, tanpa mengubah logika billing.

**Architecture:** Satu Blade component global di layout mendengarkan event browser `receipt-printed`. Aksi Livewire mengirim payload struk lewat event; alur charging membawa payload lewat session flash melewati redirect. CSS keyframes menganimasikan kertas dan baris teks, Alpine menangani buka/tutup.

**Tech Stack:** Laravel 13, Livewire 4 SFC, Flux 2, Tailwind CSS 4, Alpine.js (bawaan Livewire).

**Spec:** `docs/superpowers/specs/2026-11-12-receipt-printer-animation-design.md`

## Global Constraints

- Tanpa dependency baru.
- Tidak mengubah alur billing; debit token charging tetap di `StopChargingSession`.
- Repo bukan git repository; checkpoint berupa test/build, bukan commit.
- Ikuti konvensi yang ada: Livewire 4 SFC di `resources/views/pages/`, Blade component di `resources/views/components/`.
- Jalankan `vendor/bin/pint --dirty --format agent` setelah mengubah file PHP.
- Jalankan `npm run build` setelah mengubah CSS/Blade.
- Aksesibilitas: `role="dialog"`, `aria-modal`, tutup via Escape, fokus ke tombol tutup, hormati `prefers-reduced-motion`.

## Review Focus

1. **Bentuk payload event** — Livewire harus dispatch `receipt-printed` dengan named param `receipt: [...]`; Alpine membaca `$event.detail.receipt`. Dispatch posisional akan membuat struk kosong. Ditest di Task 2.
2. **`x-cloak` tidak terdefinisi** — overlay bisa berkedip di setiap page load. Ditangani di Task 1.
3. **Flash hilang saat redirect `wire:navigate`** — animasi charging tidak muncul. Ditest di Task 3.
4. **`wire:poll.1s` me-render ulang halaman charging** — component berada di layout, di luar root Livewire; verifikasi manual bahwa animasi tidak tertutup.
5. **Aksesibilitas & reduced motion** — Escape, fokus, dan animasi mati saat `prefers-reduced-motion`. Verifikasi manual.
6. **Estimasi struk melenceng dari simulator** — struk memakai `EembcSimulator::START_SOC` dan kapasitas baterai kendaraan; ini display-only, bukan angka billing.

---

### Task 1: Komponen printer mini + CSS + mount global

**Files:**
- Create: `resources/views/components/receipt-printer.blade.php`
- Modify: `resources/css/app.css` (tambah `[x-cloak]`, keyframes, reduced motion)
- Modify: `resources/views/layouts/app/sidebar.blade.php` (mount component sebelum `@fluxScripts`)

**Interfaces:**
- Consumes: event browser `receipt-printed` dengan `event.detail.receipt` berbentuk:
  ```php
  [
      'title' => string,
      'reference' => string,
      'lines' => array<int, array{label: string, value: string}>,
      'total' => string,
      'status' => string,
      'footer' => string,
  ]
  ```
- Produces: `<x-receipt-printer />` yang siap dipakai global; tidak ada API server.

- [ ] **Step 1: Tambah CSS animasi ke `resources/css/app.css`**

Tambahkan di akhir file:

```css
[x-cloak] {
    display: none !important;
}

@keyframes receipt-print {
    from {
        clip-path: inset(0 0 100% 0);
    }
    to {
        clip-path: inset(0 0 0 0);
    }
}

@keyframes receipt-line {
    from {
        opacity: 0;
        transform: translateY(4px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.receipt-paper {
    animation: receipt-print 1.1s cubic-bezier(0.22, 1, 0.36, 1) both;
}

.receipt-line {
    animation: receipt-line 0.25s ease-out both;
    animation-delay: calc(var(--i, 0) * 90ms + 450ms);
}

@media (prefers-reduced-motion: reduce) {
    .receipt-paper,
    .receipt-line {
        animation: none;
    }
}
```

- [ ] **Step 2: Buat `resources/views/components/receipt-printer.blade.php`**

```blade
@props([])

<div
    x-data="{
        open: false,
        receipt: null,
        present(receipt) {
            this.receipt = receipt;
            this.open = true;
            this.$nextTick(() => this.$refs.close?.focus());
        },
        close() {
            this.open = false;
        },
    }"
    x-on:receipt-printed.window="present($event.detail.receipt)"
    x-on:keydown.escape.window="open && close()"
    x-show="open"
    x-cloak
    x-transition.opacity
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="receipt-printer-title"
>
    <div class="absolute inset-0 bg-zinc-950/60 backdrop-blur-sm" x-on:click="close()"></div>

    <div class="relative w-full max-w-xs">
        <div class="rounded-2xl bg-zinc-900 p-4 shadow-2xl ring-1 ring-white/10">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-semibold uppercase tracking-[0.2em] text-zinc-400">SPKLU</span>
                <span class="size-2 animate-pulse rounded-full bg-emerald-400"></span>
            </div>
            <div class="mt-3 h-2 rounded-full bg-zinc-950 ring-1 ring-white/10"></div>
        </div>

        <div class="receipt-paper mx-auto -mt-1 w-[88%] rounded-b-md border border-zinc-200 bg-white">
            <template x-if="receipt">
                <div class="px-4 pb-5 pt-3 text-zinc-900">
                    <p id="receipt-printer-title" class="text-center text-xs font-bold uppercase tracking-widest" x-text="receipt.title"></p>
                    <p class="mt-1 text-center font-mono text-[10px] text-zinc-500" x-text="receipt.reference"></p>

                    <div class="mt-3 space-y-1 border-t border-dashed border-zinc-300 pt-3">
                        <template x-for="(line, index) in receipt.lines" :key="index">
                            <div class="receipt-line flex justify-between gap-3 text-[11px]" :style="`--i: ${index}`">
                                <span class="text-zinc-500" x-text="line.label"></span>
                                <span class="text-right font-medium" x-text="line.value"></span>
                            </div>
                        </template>
                    </div>

                    <div class="mt-3 flex items-center justify-between border-t border-dashed border-zinc-300 pt-3">
                        <span class="text-[11px] font-semibold uppercase">Total</span>
                        <span class="text-sm font-bold tabular-nums" x-text="receipt.total"></span>
                    </div>

                    <div class="mt-3 flex justify-center">
                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-[10px] font-bold uppercase tracking-widest text-emerald-700" x-text="receipt.status"></span>
                    </div>

                    <p class="mt-3 text-center text-[9px] text-zinc-400" x-text="receipt.footer"></p>
                </div>
            </template>
        </div>

        <button
            type="button"
            x-ref="close"
            x-on:click="close()"
            class="mt-3 w-full rounded-xl bg-white/10 px-4 py-2 text-sm font-semibold text-white ring-1 ring-white/20 transition hover:bg-white/20"
        >
            Tutup
        </button>
    </div>
</div>
```

- [ ] **Step 3: Mount component di `resources/views/layouts/app/sidebar.blade.php`**

Tambahkan tepat setelah `{{ $slot }}` dan sebelum `@persist('toast')`:

```blade
<x-receipt-printer />
```

- [ ] **Step 4: Build frontend**

Run: `npm run build`
Expected: build sukses tanpa error; kelas `receipt-paper`/`receipt-line` dan `[x-cloak]` masuk ke CSS hasil build.

- [ ] **Step 5: Cek tidak ada regresi halaman**

Run: `php artisan test --compact tests/Feature/Pages/PagesAccessTest.php`
Expected: semua test lulus.

---

### Task 2: Trigger top up di halaman dompet

**Files:**
- Modify: `resources/views/pages/wallet/⚡index.blade.php`
- Test: `tests/Feature/Pages/ReceiptPrinterTest.php` (create)

**Interfaces:**
- Consumes: `PurchaseTokenPack::handle(...): Topup` (sudah ada), `Wallet::forUser(...)` (sudah ada).
- Produces: event `receipt-printed` dengan payload `receipt` setelah `purchase()` sukses.

- [ ] **Step 1: Tulis test yang gagal**

Buat `tests/Feature/Pages/ReceiptPrinterTest.php`:

```php
<?php

use App\Models\TokenPack;
use App\Models\User;
use Livewire\Livewire;

test('buying a token pack dispatches the receipt printer event', function () {
    $user = User::factory()->create();
    $pack = TokenPack::factory()->create([
        'name' => 'Paket Hemat',
        'energy_kwh' => 20,
        'bonus_kwh' => 1,
        'price_idr' => 50000,
    ]);

    $this->actingAs($user);

    Livewire::test('pages::wallet.index')
        ->set('selectedPackId', $pack->id)
        ->call('purchase')
        ->assertHasNoErrors()
        ->assertDispatched('receipt-printed', function (string $name, array $params): bool {
            $receipt = $params['receipt'];

            return $receipt['title'] === 'STRUK TOP UP'
                && $receipt['status'] === 'LUNAS'
                && collect($receipt['lines'])->contains(
                    fn (array $line): bool => $line['label'] === 'Paket' && $line['value'] === 'Paket Hemat',
                );
        });
});
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --compact --filter="buying a token pack dispatches the receipt printer event"`
Expected: FAIL karena event `receipt-printed` belum di-dispatch.

- [ ] **Step 3: Implementasi dispatch di `resources/views/pages/wallet/⚡index.blade.php`**

Ubah `purchase()` menjadi:

```php
public function purchase(): void
{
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
```

Hapus `use Flux\Flux;` karena toast sukses sudah diganti animasi.

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan test --compact --filter="buying a token pack dispatches the receipt printer event"`
Expected: PASS.

- [ ] **Step 5: Jalankan test dompet yang ada**

Run: `php artisan test --compact tests/Feature/Wallet tests/Feature/Pages/PagesAccessTest.php`
Expected: semua lulus.

- [ ] **Step 6: Format PHP**

Run: `vendor/bin/pint --dirty --format agent`
Expected: tidak ada perubahan format yang tersisa.

---

### Task 3: Trigger mulai charging

**Files:**
- Modify: `resources/views/pages/stations/⚡index.blade.php`
- Modify: `resources/views/pages/charging/⚡show.blade.php`
- Test: `tests/Feature/Pages/ReceiptPrinterTest.php` (tambah dua test)

**Interfaces:**
- Consumes: `StartChargingSession::handle(...): ChargingSession`, `EembcSimulator::START_SOC`, `EembcSimulator::DEFAULT_BATTERY_KWH`, `ChargingSession::requiredTokensFor(float): float`, `Wallet::forUser(...)`.
- Produces: session flash `receipt` setelah `start()`; event `receipt-printed` saat `charging.show` mount jika flash ada.

- [ ] **Step 1: Tulis test flash yang gagal**

Tambahkan ke `tests/Feature/Pages/ReceiptPrinterTest.php`:

```php
use App\Enums\ChargerStatus;
use App\Models\Charger;
use App\Models\Vehicle;
use App\Models\Wallet;

test('starting a charging session flashes a receipt for the charging page', function () {
    $user = User::factory()->create();
    Wallet::forUser($user)->credit(50);
    $vehicle = Vehicle::factory()->create(['user_id' => $user->id]);
    $charger = Charger::factory()->create(['status' => ChargerStatus::Available]);

    $this->actingAs($user);

    Livewire::test('pages::stations.index')
        ->set('chargerId', $charger->id)
        ->set('vehicleId', $vehicle->id)
        ->set('targetSoc', 100)
        ->set('simulationSpeed', 60)
        ->call('start')
        ->assertRedirect()
        ->assertSessionHas('receipt', function (array $receipt): bool {
            return $receipt['title'] === 'STRUK PENGISIAN'
                && $receipt['status'] === 'LUNAS';
        });
});
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --compact --filter="starting a charging session flashes a receipt"`
Expected: FAIL karena flash `receipt` belum diisi.

- [ ] **Step 3: Implementasi flash di `resources/views/pages/stations/⚡index.blade.php`**

Tambahkan import:

```php
use App\Actions\Charging\EembcSimulator;
use App\Models\Wallet;
```

Ganti bagian setelah `$session = (new StartChargingSession)->handle(...)` sampai `$this->redirect(...)` menjadi:

```php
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
    'footer' => 'Simulasi SPKLU · terima kasih',
]);

$this->redirect(route('charging.show', $session), navigate: true);
```

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan test --compact --filter="starting a charging session flashes a receipt"`
Expected: PASS.

- [ ] **Step 5: Tulis test dispatch mount yang gagal**

Tambahkan ke `tests/Feature/Pages/ReceiptPrinterTest.php`:

```php
use App\Models\ChargingSession;

test('the charging page dispatches the receipt printer event when a receipt is flashed', function () {
    $user = User::factory()->create();
    $session = ChargingSession::factory()->charging()->create(['user_id' => $user->id]);

    $this->actingAs($user);
    $this->withSession(['receipt' => [
        'title' => 'STRUK PENGISIAN',
        'reference' => $session->reference,
        'lines' => [],
        'total' => 'Rp 0',
        'status' => 'LUNAS',
        'footer' => 'Simulasi SPKLU',
    ]]);

    Livewire::test('pages::charging.show', ['session' => $session])
        ->assertDispatched('receipt-printed');
});
```

- [ ] **Step 6: Jalankan test, pastikan gagal**

Run: `php artisan test --compact --filter="the charging page dispatches the receipt printer event"`
Expected: FAIL karena `mount()` belum men-dispatch event.

- [ ] **Step 7: Implementasi dispatch di `resources/views/pages/charging/⚡show.blade.php`**

Di `mount()`, setelah `$this->session = $session;`, tambahkan:

```php
if ($receipt = session('receipt')) {
    $this->dispatch('receipt-printed', receipt: $receipt);
}
```

- [ ] **Step 8: Jalankan test, pastikan lulus**

Run: `php artisan test --compact --filter="the charging page dispatches the receipt printer event"`
Expected: PASS.

- [ ] **Step 9: Jalankan test charging yang ada**

Run: `php artisan test --compact tests/Feature/Charging tests/Feature/Pages/PagesAccessTest.php`
Expected: semua lulus.

- [ ] **Step 10: Format PHP**

Run: `vendor/bin/pint --dirty --format agent`
Expected: tidak ada perubahan format yang tersisa.

---

### Task 4: Verifikasi akhir

**Files:**
- Tidak ada file baru.

- [ ] **Step 1: Jalankan seluruh test**

Run: `php artisan test --compact`
Expected: semua test lulus.

- [ ] **Step 2: Jalankan static analysis**

Run: `vendor/bin/phpstan analyse --no-progress --memory-limit=1G`
Expected: 0 error.

- [ ] **Step 3: Build frontend**

Run: `npm run build`
Expected: build sukses.

- [ ] **Step 4: Verifikasi manual di browser**

Jalankan `composer run dev` (atau `php artisan serve` + `npm run dev`), lalu:

1. Buka `/wallet`, pilih paket, klik **Bayar (Simulasi)** → printer mini muncul di tengah, struk top up keluar, tombol **Tutup** berfungsi, Escape menutup.
2. Buka `/stations`, pilih charger + kendaraan, klik **Mulai Pengisian** → halaman charging terbuka dan printer mini muncul dengan struk pengisian.
3. Pastikan `wire:poll.1s` di halaman charging tidak menutup animasi.
4. Aktifkan reduced motion di OS/browser → animasi kertas/baris tidak berjalan, struk tetap tampil.

Expected: semua perilaku sesuai.
