# Lokasi Mitra Saat Registrasi & Pembatasan Fitur Mitra — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Mitra menentukan lokasi SPKLU sekali saat registrasi, dan mitra tidak bisa memakai fitur konsumen (dompet, garasi, isi daya, riwayat).

**Architecture:** Lokasi mitra menjadi fieldset kondisional di langkah 2 wizard registrasi; `CreateNewUser` membuat `Station` dalam transaksi yang sama. Pembatasan dilakukan di `mount()` tiap halaman konsumen dengan `abort_if(..., 403)`, lalu sidebar dan dashboard menyesuaikan tampilan untuk owner.

**Tech Stack:** Laravel 13, Livewire 4 SFC, Flux UI 2, Pest 5, Fortify.

**Spec:** `docs/superpowers/specs/2026-11-13-mitra-lokasi-dan-pembatasan-design.md`

## Global Constraints

- Repo ini **bukan git repository**; langkah commit diganti checkpoint test. Jangan jalankan `git`.
- Role mitra adalah `App\Enums\UserRole::Owner` (value `owner`).
- Field lokasi registrasi: `station_name`, `station_brand`, `station_address`, `station_city`, `station_province`, `station_postal_code`, `station_operating_hours`.
- Lokasi hanya diisi saat registrasi; tidak ada form edit lokasi.
- Pembatasan halaman konsumen memakai middleware `driver` (redirect ke `operator.index`), bukan guard `mount()`; aksi mutasi memakai `abort_unless(isDriver(), 403)`.
- `OPENCODE-NOTE.md` adalah sumber kebenaran aturan akses; jangan ubah tanpa konfirmasi pemilik proyek.
- Admin **juga terblokir**: hanya role `App\Enums\UserRole::User` (driver) yang boleh memakai fitur konsumen.
- Setelah perubahan PHP: `vendor/bin/pint --dirty --format agent`.
- Verifikasi akhir: `vendor/bin/phpstan analyse --no-progress --memory-limit=1G`.

## Review Focus

1. Owner mendaftar tanpa mengisi lokasi → harus gagal validasi dan user tidak dibuat.
2. Owner mendaftar dengan lokasi → station dibuat dengan `owner_id` benar dan tampil di dashboard operator.
3. Driver mendaftar → tidak ada station dan field lokasi tidak wajib.
4. Owner **dan admin** membuka URL konsumen langsung (bukan lewat menu) → redirect ke `/operator`; aksi Livewire langsung → 403.
5. Owner **dan admin** membuka `/dashboard` → redirect ke `/operator`; sidebar menyembunyikan tautan konsumen untuk keduanya.

---

### Task 1: Lokasi SPKLU saat registrasi mitra

**Files:**
- Modify: `app/Actions/Fortify/CreateNewUser.php`
- Modify: `resources/views/pages/auth/register.blade.php`
- Test: `tests/Feature/Auth/RegistrationTest.php`

**Interfaces:**
- Consumes: `App\Models\Station` (fillable: `owner_id`, `name`, `brand`, `address`, `city`, `province`, `postal_code`, `operating_hours`, `status`), `App\Enums\StationStatus::Active`.
- Produces: `CreateNewUser::create(array $input): User` tetap sama; efek samping baru berupa satu `Station` untuk registrasi owner.

- [ ] **Step 1: Tulis test yang gagal**

Tambahkan ke `tests/Feature/Auth/RegistrationTest.php`. **Wajib** perbarui test `a registration can choose the partner role` yang sudah ada agar mengirim field lokasi, karena sekarang owner wajib mengisi lokasi:

```php
test('a registration can choose the partner role', function () {
    $this->post(route('register.store'), [
        'name' => 'Ivan Mitra',
        'email' => 'mitra-role@example.com',
        'role' => 'owner',
        'station_name' => 'Indomaret Gejayan',
        'station_brand' => 'Indomaret',
        'station_address' => 'Jl. Gejayan No. 1',
        'station_city' => 'Yogyakarta',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasNoErrors();

    expect(User::query()->where('email', 'mitra-role@example.com')->firstOrFail()->role)
        ->toBe(UserRole::Owner);
});
```

Lalu tambahkan test baru:

```php
test('a partner registration requires a station location', function () {
    $this->post(route('register.store'), [
        'name' => 'Ivan Mitra',
        'email' => 'mitra-no-location@example.com',
        'role' => 'owner',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors(['station_name', 'station_brand', 'station_address', 'station_city']);

    expect(User::query()->where('email', 'mitra-no-location@example.com')->exists())->toBeFalse();
});

test('a partner registration creates the station at the chosen location', function () {
    $this->post(route('register.store'), [
        'name' => 'Ivan Mitra',
        'email' => 'mitra-location@example.com',
        'role' => 'owner',
        'station_name' => 'Indomaret Gejayan',
        'station_brand' => 'Indomaret',
        'station_address' => 'Jl. Gejayan No. 1',
        'station_city' => 'Yogyakarta',
        'station_province' => 'DI Yogyakarta',
        'station_postal_code' => '55281',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasNoErrors();

    $user = User::query()->where('email', 'mitra-location@example.com')->firstOrFail();
    $station = $user->stations()->first();

    expect($station)->not->toBeNull()
        ->and($station->name)->toBe('Indomaret Gejayan')
        ->and($station->brand)->toBe('Indomaret')
        ->and($station->city)->toBe('Yogyakarta')
        ->and($station->status)->toBe(\App\Enums\StationStatus::Active);

    $this->actingAs($user)->get(route('operator.index'))
        ->assertOk()
        ->assertSee('Indomaret Gejayan');
});

test('a driver registration does not create a station', function () {
    $this->post(route('register.store'), [
        'name' => 'Budi Driver',
        'email' => 'driver-no-station@example.com',
        'role' => 'user',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasNoErrors();

    expect(\App\Models\Station::query()->count())->toBe(0);
});
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --compact tests/Feature/Auth/RegistrationTest.php`
Expected: FAIL — field lokasi belum divalidasi/dibuat dan test partner role lama gagal karena lokasi belum dikirim.

- [ ] **Step 3: Implementasi validasi dan pembuatan station**

Di `app/Actions/Fortify/CreateNewUser.php`, tambahkan import `App\Enums\StationStatus` dan `App\Models\Station`. Sebelum `Validator::make`, hitung:

```php
$isOwner = ($input['role'] ?? null) === UserRole::Owner->value;
```

Tambahkan aturan validasi:

```php
'station_name' => [Rule::requiredIf($isOwner), 'nullable', 'string', 'max:255'],
'station_brand' => [Rule::requiredIf($isOwner), 'nullable', 'string', 'max:255'],
'station_address' => [Rule::requiredIf($isOwner), 'nullable', 'string', 'max:255'],
'station_city' => [Rule::requiredIf($isOwner), 'nullable', 'string', 'max:255'],
'station_province' => ['nullable', 'string', 'max:255'],
'station_postal_code' => ['nullable', 'string', 'max:10'],
'station_operating_hours' => ['nullable', 'string', 'max:255'],
```

Di dalam `DB::transaction`, setelah `assignRole` dan sebelum `Wallet::forUser`, tambahkan:

```php
if ($isOwner) {
    Station::create([
        'owner_id' => $user->id,
        'name' => $input['station_name'],
        'brand' => $input['station_brand'],
        'address' => $input['station_address'],
        'city' => $input['station_city'],
        'province' => $input['station_province'] ?? null,
        'postal_code' => $input['station_postal_code'] ?? null,
        'operating_hours' => ($input['station_operating_hours'] ?? null) ?: '24 Jam',
        'status' => StationStatus::Active,
    ]);
}
```

- [ ] **Step 4: Tambahkan fieldset lokasi ke wizard registrasi**

Di `resources/views/pages/auth/register.blade.php`:

1. Perbarui `$initialStep` agar error field station kembali ke langkah 2:

```php
$initialStep = match (true) {
    $errors->hasAny(['password', 'password_confirmation']) => 3,
    $errors->hasAny(['role', 'station_name', 'station_brand', 'station_address', 'station_city', 'station_province', 'station_postal_code', 'station_operating_hours']) => 2,
    default => 1,
};
```

2. Di dalam `data-step-panel="2"`, setelah `flux:radio.group`, tambahkan fieldset (default tersembunyi kecuali `old('role') === 'owner'`). Gunakan inline `style` untuk menyembunyikan, bukan kelas `hidden`, agar tidak bentrok dengan `flex`:

```blade
<div data-owner-location class="flex flex-col gap-4 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700" @if (old('role') !== 'owner') style="display: none" @endif>
    <div>
        <p class="text-sm font-semibold text-zinc-900 dark:text-white">Lokasi SPKLU</p>
        <p class="text-xs text-zinc-500">Lokasi hanya bisa ditentukan sekali saat pendaftaran.</p>
    </div>

    <flux:input name="station_name" label="Nama SPKLU / toko" :value="old('station_name')" placeholder="Indomaret Gejayan" />
    <flux:input name="station_brand" label="Merek minimarket" :value="old('station_brand')" placeholder="Indomaret" />
    <flux:input name="station_address" label="Alamat" :value="old('station_address')" placeholder="Jl. Gejayan No. 1" />
    <div class="grid grid-cols-2 gap-3">
        <flux:input name="station_city" label="Kota" :value="old('station_city')" placeholder="Yogyakarta" />
        <flux:input name="station_province" label="Provinsi" :value="old('station_province')" placeholder="DI Yogyakarta" />
    </div>
    <div class="grid grid-cols-2 gap-3">
        <flux:input name="station_postal_code" label="Kode pos" :value="old('station_postal_code')" placeholder="55281" />
        <flux:input name="station_operating_hours" label="Jam operasional" :value="old('station_operating_hours', '24 Jam')" placeholder="24 Jam" />
    </div>
</div>

<p data-step-error="2" class="hidden rounded-xl bg-red-50 px-4 py-3 text-sm font-medium text-red-700"></p>
```

3. Di script wizard, tambahkan logika toggle dan validasi langkah 2:

```js
const ownerLocation = wizard.querySelector('[data-owner-location]');
const roleInputs = form.querySelectorAll('input[name="role"]');

const syncOwnerLocation = () => {
    const selected = form.querySelector('input[name="role"]:checked')?.value;

    if (ownerLocation) {
        ownerLocation.style.display = selected === 'owner' ? 'flex' : 'none';
    }
};

roleInputs.forEach((input) => input.addEventListener('change', syncOwnerLocation));
syncOwnerLocation();

const validateStepTwo = () => {
    const selected = form.querySelector('input[name="role"]:checked')?.value;

    if (selected !== 'owner') {
        showErrors(2, '');
        return true;
    }

    for (const key of ['station_name', 'station_brand', 'station_address', 'station_city']) {
        if (!field(key)?.value.trim()) {
            showErrors(2, 'Lengkapi lokasi SPKLU terlebih dahulu.');
            return false;
        }
    }

    showErrors(2, '');
    return true;
};
```

4. Panggil `validateStepTwo()` di handler klik `[data-step-next]` saat `step === 2`, dan di handler `keydown` saat `step === 2`.

- [ ] **Step 5: Jalankan test untuk memastikan lulus**

Run: `php artisan test --compact tests/Feature/Auth/RegistrationTest.php`
Expected: PASS.

- [ ] **Step 6: Checkpoint**

Run: `vendor/bin/pint --dirty --format agent`
Expected: tidak ada error format.

---

### Task 2: Blokir fitur konsumen untuk non-driver

**Files:**
- Modify: `routes/web.php`
- Verify: `app/Http/Middleware/EnsureUserIsDriver.php`, `bootstrap/app.php`, `app/Models/User.php`
- Verify: `resources/views/pages/wallet/⚡index.blade.php`, `garage/⚡index.blade.php` (action guards)
- Test: `tests/Feature/Pages/PagesAccessTest.php`

**Interfaces:**
- Consumes: `App\Models\User::isDriver(): bool`, middleware alias `driver`.
- Produces: owner **dan admin** di-redirect dari semua halaman konsumen ke `operator.index`; aksi `purchase()`/`add()` menolak non-driver dengan 403.

> `OPENCODE-NOTE.md` adalah sumber kebenaran aturan akses: **redirect, bukan 403**, dan route konsumen **harus tetap di dalam grup middleware `driver`**. Jangan menambahkan guard `abort_if`/`abort_unless` di `mount()` halaman konsumen.

- [ ] **Step 1: Tulis test**

Tambahkan/perbarui `tests/Feature/Pages/PagesAccessTest.php`:

```php
test('owners and admins are redirected from every consumer page', function (string $state) {
    $this->actingAs(User::factory()->{$state}()->create());

    foreach (['wallet.index', 'garage.index', 'stations.index', 'history.index'] as $route) {
        $this->get(route($route))->assertRedirect(route('operator.index'));
    }
})->with(['owner', 'admin']);

test('owners and admins cannot buy a token pack or add a vehicle', function (string $state) {
    $user = User::factory()->{$state}()->create();
    $pack = TokenPack::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::wallet.index')
        ->set('selectedPackId', $pack->id)
        ->call('purchase')
        ->assertStatus(403);

    Livewire::test('pages::garage.index')
        ->set('name', 'Ioniq 5')
        ->set('type', 'mobil')
        ->set('batteryCapacityKwh', 72.6)
        ->set('connectorType', 'ccs2')
        ->call('add')
        ->assertStatus(403);

    expect($user->topups()->count())->toBe(0)
        ->and($user->vehicles()->count())->toBe(0);
})->with(['owner', 'admin']);
```

- [ ] **Step 2: Jalankan test**

Run: `php artisan test --compact tests/Feature/Pages/PagesAccessTest.php`
Expected: PASS. Jika FAIL, pulihkan implementasi sesuai `OPENCODE-NOTE.md`:
- `routes/web.php` — `wallet`, `garage`, `stations`, `history` berada di dalam `Route::middleware('driver')->group(...)`, bersama `dashboard`/`charging`.
- Halaman konsumen **tidak** memiliki guard `mount()` tambahan.
- `purchase()` dan `add()` tetap memakai `abort_unless(auth()->user()->isDriver(), 403)`.

- [ ] **Step 3: Checkpoint**

Run: `vendor/bin/pint --format agent routes/web.php tests/Feature/Pages/PagesAccessTest.php`
Expected: tidak ada error format.

---

### Task 3: Sidebar dan dashboard untuk non-driver

**Files:**
- Verify: `resources/views/layouts/app/sidebar.blade.php`
- Verify: `routes/web.php` + `app/Http/Middleware/EnsureUserIsDriver.php`
- Test: `tests/Feature/Pages/PagesAccessTest.php`

**Interfaces:**
- Consumes: `App\Models\User::isDriver(): bool`, route `operator.index`.
- Produces: owner dan admin diarahkan dari `dashboard` ke `operator.index`; sidebar keduanya tidak memuat tautan konsumen.

> Catatan: implementasi ini sudah ada dari pekerjaan paralel (`2026-11-13-mitra-operator-only-access`). Task ini hanya menambah test yang mengunci perilaku; jangan ubah sidebar menjadi `@unless (isOwner())` karena admin juga harus terkunci.

- [ ] **Step 1: Tulis test yang gagal**

Tambahkan ke `tests/Feature/Pages/PagesAccessTest.php`:

```php
test('the sidebar hides driver links from an owner and an admin', function (string $state) {
    $owner = User::factory()->{$state}()->create();
    Station::factory()->create(['owner_id' => $owner->id]);

    $this->actingAs($owner)->get(route('operator.index'))
        ->assertOk()
        ->assertDontSee('Dompet')
        ->assertDontSee('Garasi')
        ->assertDontSee('Isi Daya')
        ->assertDontSee('Riwayat');
})->with(['owner', 'admin']);

test('owners and admins are redirected from the dashboard to the operator dashboard', function (string $state) {
    $this->actingAs(User::factory()->{$state}()->create())
        ->get(route('dashboard'))
        ->assertRedirect(route('operator.index'));
})->with(['owner', 'admin']);
```

- [ ] **Step 2: Jalankan test**

Run: `php artisan test --compact tests/Feature/Pages/PagesAccessTest.php --filter="sidebar hides|redirected from the dashboard"`
Expected: PASS (perilaku sudah diimplementasikan oleh middleware/sidebar yang ada). Jika FAIL, perbaiki implementasi berikut:
- `routes/web.php` — `/dashboard` dan halaman charging berada di grup middleware `driver`.
- `resources/views/layouts/app/sidebar.blade.php` — item konsumen dibungkus `@if (auth()->user()->isDriver())`, item Operator di `@else`.

- [ ] **Step 3: Jalankan seluruh file test**

Run: `php artisan test --compact tests/Feature/Pages/PagesAccessTest.php`
Expected: PASS.

- [ ] **Step 4: Checkpoint**

Run: `vendor/bin/pint --format agent tests/Feature/Pages/PagesAccessTest.php`
Expected: tidak ada error format.

---

### Task 4: Verifikasi penuh

**Files:**
- Tidak ada file baru.

- [ ] **Step 1: Jalankan seluruh test**

Run: `php artisan test --compact`
Expected: semua test PASS.

- [ ] **Step 2: Jalankan PHPStan**

Run: `vendor/bin/phpstan analyse --no-progress --memory-limit=1G`
Expected: `[OK] No errors`.

- [ ] **Step 3: Build frontend bila ada perubahan tampilan yang tidak muncul**

Run: `npm run build`
Expected: build sukses.
