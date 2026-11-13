# Mitra/Admin Operator-Only Access Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Akun mitra (`owner`) dan admin (HQ) tidak bisa memakai fitur pengguna EV (top up token, garasi, isi daya, riwayat, dashboard) dan diarahkan ke dashboard operator.

**Architecture:** Satu middleware `EnsureUserIsDriver` menjaga semua route konsumen dan me-redirect non-driver ke `operator.index`. Dua aksi mutasi (`purchase`, `add`) diberi guard 403 sebagai jaring pengaman karena endpoint Livewire update tidak melewati middleware route. Sidebar dan dashboard disesuaikan agar tidak menampilkan menu yang tidak bisa diakses.

**Tech Stack:** PHP 8.5, Laravel 13, Livewire 4 SFC, Flux, Pest, Pint, PHPStan.

**Spec:** Desain disetujui di sesi 2026-11-13 (tidak ada file spec terpisah). Ringkasan: hanya `UserRole::User` yang boleh mengakses fitur konsumen; `owner` dan `admin` hanya operator.

## Global Constraints

- Role yang diizinkan memakai fitur konsumen: hanya `App\Enums\UserRole::User`.
- Non-driver diarahkan ke `route('operator.index')` (bukan 403) saat membuka halaman.
- Aksi mutasi menolak non-driver dengan 403.
- Jangan mengubah registrasi, pembuatan wallet, atau data lama.
- Ikuti pola yang ada: guard di komponen memakai `abort_unless`, test memakai Pest + factory state (`owner()`, `admin()`).
- Setelah mengubah PHP: `vendor/bin/pint --dirty --format agent`.

## Review Focus

- Guest membuka route konsumen → tetap redirect ke login (`auth` berjalan sebelum `driver`).
- Owner/admin yang punya sesi charging aktif → tidak bisa membuka halaman sesi; sesi difinalisasi scheduler.
- Non-driver memanggil aksi Livewire langsung → 403, bukan error 500.
- Admin tetap melihat semua stasiun di dashboard operator.
- Driver tidak berubah perilakunya (semua test lama hijau).

---

### Task 1: Gate driver-only untuk route konsumen

**Files:**
- Modify: `app/Models/User.php`
- Create: `app/Http/Middleware/EnsureUserIsDriver.php`
- Modify: `bootstrap/app.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Pages/PagesAccessTest.php`
- Test: `tests/Feature/Domain/UserRolesTest.php`

**Interfaces:**
- Produces: `User::isDriver(): bool` — `true` hanya untuk `UserRole::User`.
- Produces: middleware alias `driver` → `App\Http\Middleware\EnsureUserIsDriver`.

- [ ] **Step 1: Write the failing tests**

Tambahkan ke `tests/Feature/Domain/UserRolesTest.php`:

```php
test('only the driver role is recognised as a driver', function () {
    expect(User::factory()->create()->isDriver())->toBeTrue()
        ->and(User::factory()->owner()->create()->isDriver())->toBeFalse()
        ->and(User::factory()->admin()->create()->isDriver())->toBeFalse();
});
```

Tambahkan ke `tests/Feature/Pages/PagesAccessTest.php`:

```php
test('owners and admins are redirected from driver pages to the operator dashboard', function (string $state) {
    $user = User::factory()->{$state}()->create();
    $session = ChargingSession::factory()->charging()->create(['user_id' => $user->id]);

    $routes = [
        route('dashboard'),
        route('stations.index'),
        route('wallet.index'),
        route('history.index'),
        route('garage.index'),
        route('charging.show', $session),
        route('charging.receipt', $session),
    ];

    foreach ($routes as $url) {
        $this->actingAs($user)->get($url)->assertRedirect(route('operator.index'));
    }
})->with(['owner', 'admin']);
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `vendor/bin/pest tests/Feature/Domain/UserRolesTest.php tests/Feature/Pages/PagesAccessTest.php --filter="driver role|redirected from driver pages"`
Expected: FAIL — `isDriver()` tidak ada / route masih 200.

- [ ] **Step 3: Implement `isDriver()` in `app/Models/User.php`**

Tambahkan setelah `isOwner()`:

```php
/**
 * Determine if the user is a driver (consumer of charging services).
 */
public function isDriver(): bool
{
    return $this->hasRole(UserRole::User);
}
```

- [ ] **Step 4: Create `app/Http/Middleware/EnsureUserIsDriver.php`**

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsDriver
{
    /**
     * Redirect station owners and admins to the operator dashboard.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isDriver()) {
            return redirect()->route('operator.index');
        }

        return $next($request);
    }
}
```

- [ ] **Step 5: Register the alias in `bootstrap/app.php`**

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->alias([
        'driver' => \App\Http\Middleware\EnsureUserIsDriver::class,
    ]);
})
```

- [ ] **Step 6: Group the consumer routes in `routes/web.php`**

```php
Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('operator', 'pages::operator.index')->name('operator.index');

    Route::middleware('driver')->group(function () {
        Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');
        Route::livewire('stations', 'pages::stations.index')->name('stations.index');
        Route::livewire('charge/{session}', 'pages::charging.show')->name('charging.show');
        Route::livewire('receipt/{session}', 'pages::charging.receipt')->name('charging.receipt');
        Route::livewire('wallet', 'pages::wallet.index')->name('wallet.index');
        Route::livewire('history', 'pages::history.index')->name('history.index');
        Route::livewire('garage', 'pages::garage.index')->name('garage.index');
    });
});
```

- [ ] **Step 7: Run tests to verify they pass**

Run: `vendor/bin/pest tests/Feature/Domain/UserRolesTest.php tests/Feature/Pages/PagesAccessTest.php`
Expected: PASS.

- [ ] **Step 8: Format**

Run: `vendor/bin/pint --dirty --format agent`
Expected: no style errors.

---

### Task 2: Guard aksi top up dan tambah kendaraan

**Files:**
- Modify: `resources/views/pages/wallet/⚡index.blade.php`
- Modify: `resources/views/pages/garage/⚡index.blade.php`
- Test: `tests/Feature/Pages/PagesAccessTest.php`

**Interfaces:**
- Consumes: `User::isDriver()` dari Task 1.

- [ ] **Step 1: Write the failing tests**

Tambahkan ke `tests/Feature/Pages/PagesAccessTest.php`:

```php
test('owners and admins cannot buy a token pack', function (string $state) {
    $user = User::factory()->{$state}()->create();
    $pack = TokenPack::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::wallet.index')
        ->set('selectedPackId', $pack->id)
        ->call('purchase')
        ->assertStatus(403);

    expect((float) $user->wallet->fresh()->balance_kwh)->toBe(0.0);
})->with(['owner', 'admin']);

test('owners and admins cannot add a vehicle', function (string $state) {
    $user = User::factory()->{$state}()->create();

    $this->actingAs($user);

    Livewire::test('pages::garage.index')
        ->set('name', 'Ioniq 5')
        ->set('type', 'mobil')
        ->set('batteryCapacityKwh', 72.6)
        ->set('connectorType', 'ccs2')
        ->call('add')
        ->assertStatus(403);

    expect($user->vehicles()->count())->toBe(0);
})->with(['owner', 'admin']);
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `vendor/bin/pest tests/Feature/Pages/PagesAccessTest.php --filter="cannot buy a token pack|cannot add a vehicle"`
Expected: FAIL — aksi berhasil (tidak 403).

- [ ] **Step 3: Guard `purchase()` in `resources/views/pages/wallet/⚡index.blade.php`**

Tambahkan sebagai baris pertama di dalam `purchase()`:

```php
abort_unless(auth()->user()->isDriver(), 403);
```

- [ ] **Step 4: Guard `add()` in `resources/views/pages/garage/⚡index.blade.php`**

Tambahkan sebagai baris pertama di dalam `add()`:

```php
abort_unless(auth()->user()->isDriver(), 403);
```

- [ ] **Step 5: Run tests to verify they pass**

Run: `vendor/bin/pest tests/Feature/Pages/PagesAccessTest.php`
Expected: PASS.

- [ ] **Step 6: Format**

Run: `vendor/bin/pint --dirty --format agent`
Expected: no style errors.

---

### Task 3: Sesuaikan sidebar dan dashboard

**Files:**
- Modify: `resources/views/layouts/app/sidebar.blade.php`
- Modify: `resources/views/pages/⚡dashboard.blade.php`

**Interfaces:**
- Consumes: `User::isDriver()` dari Task 1.

- [ ] **Step 1: Hide consumer navigation for non-drivers**

Di `resources/views/layouts/app/sidebar.blade.php`, bungkus item Dashboard, Isi Daya, Dompet, Riwayat, dan Garasi dengan `@if (auth()->user()->isDriver())`, dan tampilkan item Operator di `@else`. Ganti blok `@if (auth()->user()->isOwner() || auth()->user()->isAdmin())` yang sekarang membungkus item Operator.

Hasil blok nav:

```blade
<flux:sidebar.group :heading="__('SPKLU')" class="grid">
    @if (auth()->user()->isDriver())
        <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
            {{ __('Dashboard') }}
        </flux:sidebar.item>
        <flux:sidebar.item icon="bolt" :href="route('stations.index')" :current="request()->routeIs('stations.*')" wire:navigate>
            {{ __('Isi Daya') }}
        </flux:sidebar.item>
        <flux:sidebar.item icon="wallet" :href="route('wallet.index')" :current="request()->routeIs('wallet.*')" wire:navigate>
            {{ __('Dompet') }}
        </flux:sidebar.item>
        <flux:sidebar.item icon="clock" :href="route('history.index')" :current="request()->routeIs('history.*')" wire:navigate>
            {{ __('Riwayat') }}
        </flux:sidebar.item>
        <flux:sidebar.item icon="truck" :href="route('garage.index')" :current="request()->routeIs('garage.*')" wire:navigate>
            {{ __('Garasi') }}
        </flux:sidebar.item>
    @else
        <flux:sidebar.item icon="chart-bar" :href="route('operator.index')" :current="request()->routeIs('operator.*')" wire:navigate>
            {{ __('Operator') }}
        </flux:sidebar.item>
    @endif
</flux:sidebar.group>
```

- [ ] **Step 2: Point the logo at the right home**

Ganti `:href="route('dashboard')"` pada `<x-app-logo>` menjadi:

```blade
:href="auth()->user()->isDriver() ? route('dashboard') : route('operator.index')"
```

- [ ] **Step 3: Remove the dead mitra callout from the dashboard**

Hapus seluruh blok berikut dari `resources/views/pages/⚡dashboard.blade.php`:

```blade
@if (auth()->user()->isOwner() || auth()->user()->isAdmin())
    <flux:callout variant="info" icon="chart-bar" heading="Anda terdaftar sebagai Mitra">
        ...
    </flux:callout>
@endif
```

- [ ] **Step 4: Run the full suite and build**

Run: `vendor/bin/pest --compact`
Expected: PASS.

Run: `npm run build`
Expected: build sukses.

- [ ] **Step 5: Format**

Run: `vendor/bin/pint --dirty --format agent`
Expected: no style errors.
