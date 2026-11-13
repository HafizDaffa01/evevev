# Simulasi SPKLU EV Power Station — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Membangun alur pengendara EV (daftar/login → pilih charger → simulasi pengisian → billing & struk → top up token) plus dashboard operator, seluruhnya dengan simulasi di atas fondasi Laravel + Livewire 4 + Flux yang sudah ada.

**Architecture:** Logika domain diletakkan di `app/Actions/` sebagai kelas invokable, bukan di komponen UI. Simulasi perangkat EEMBC (`EembcSimulator`) bersifat deterministik: bacaan dihitung dari `started_at` × `simulation_speed`, sehingga tidak butuh tabel telemetri dan tetap akurat walau poll terlewat. Halaman UI adalah Livewire 4 single-file component di `resources/views/pages/` (prefix `⚡`), mengikuti konvensi `pages::settings.profile` yang sudah ada.

**Tech Stack:** PHP 8.5, Laravel 13.42, Livewire 4.4, Flux UI 2.21, Fortify 1.42, Pest 5.3, Tailwind 4.

**Spec:** `/tmp/opencode/ev-station-simulation-design.md`

## Global Constraints

- PHP 8.5; Laravel 13; Livewire 4.4; Flux 2.21; Pest 5.
- Ikuti konvensi file yang ada: halaman Livewire 4 SFC di `resources/views/pages/` dengan prefix `⚡`, namespace view `pages::`, route via `Route::livewire()`.
- Jangan membuat base folder baru di `app/` (tidak ada `app/Services`, `app/Support`, `app/DTO`). Kelas baru masuk ke `app/Actions/<Domain>/` atau `app/Exceptions/`.
- Jangan menambah dependensi composer/npm.
- Jangan mengubah `config/fortify.php` fitur; verifikasi email diselesaikan dengan mengisi `email_verified_at` saat registrasi.
- Semua uang dalam Rupiah integer; semua energi dalam kWh `decimal(10,4)` dibulatkan 4 desimal.
- Harga per kWh & service fee **di-snapshot** ke `charging_sessions` saat sesi dimulai; jangan pernah membaca tarif live untuk sesi yang sudah berjalan.
- SoC awal selalu 20%. Taper DC mulai di 80% SoC, turun linear ke 20% daya di 100% SoC. AC tanpa taper.
- Bahasa UI: Indonesia. Nama method & variabel: Inggris (konvensi repo).
- Setiap perubahan PHP diakhiri `vendor/bin/pint --dirty --format agent`.
- **Repo ini belum berupa git repository** (`git rev-parse` gagal). Langkah commit diganti dengan "checkpoint": jalankan test terkait. Jika Anda menjalankan `git init` lebih dulu, lakukan `git add -A && git commit` di setiap checkpoint dengan pesan yang tertulis.

## Review Focus

1. **Poll terlambat / tab dibiarkan terbuka berjam-jam** — energi & biaya harus berhenti di target SoC, tidak melewati 100% dan tidak menghasilkan biaya tak terbatas. (Task 3, 5)
2. **Mulai sesi dua kali (double-click / dua tab)** — satu charger hanya boleh punya satu sesi berjalan. (Task 4)
3. **Stop dengan energi nol** — service fee tetap tertagih; wallet tidak boleh menjadi negatif. (Task 5, 6)
4. **Baterai kendaraan null atau 0** — simulator tidak boleh membagi nol / menghasilkan NaN. (Task 3)
5. **Saldo kurang di tengah sesi** — sesi berhenti otomatis dan berstatus `Unpaid`, bukan memotong saldo sebagian. (Task 5)

---

## File Structure

**Dibuat:**
- `database/migrations/<ts>_add_simulation_fields_to_charging_sessions_table.php` — kolom `simulation_speed`, `target_soc`
- `app/Actions/Charging/ChargingReadings.php` — value object bacaan EEMBC
- `app/Actions/Charging/EembcSimulator.php` — perhitungan SoC/daya/energi/suhu
- `app/Actions/Charging/StartChargingSession.php` — validasi + buat sesi
- `app/Actions/Charging/StopChargingSession.php` — finalisasi + debit wallet
- `app/Actions/Charging/SettleChargingSession.php` — bayar sesi `Unpaid`
- `app/Actions/Wallet/PurchaseTokenPack.php` — top up simulasi
- `resources/views/pages/⚡dashboard.blade.php`
- `resources/views/pages/stations/⚡index.blade.php`
- `resources/views/pages/charging/⚡show.blade.php`
- `resources/views/pages/charging/⚡receipt.blade.php`
- `resources/views/pages/wallet/⚡index.blade.php`
- `resources/views/pages/history/⚡index.blade.php`
- `resources/views/pages/garage/⚡index.blade.php`
- `resources/views/pages/operator/⚡index.blade.php`
- `resources/views/components/stat-card.blade.php` — kartu KPI reusable
- `tests/Feature/Charging/SimulatorTest.php`, `StartChargingSessionTest.php`, `StopChargingSessionTest.php`, `SettleChargingSessionTest.php`
- `tests/Feature/Wallet/PurchaseTokenPackTest.php`
- `tests/Feature/Pages/PagesAccessTest.php`

**Dimodifikasi:**
- `app/Actions/Fortify/CreateNewUser.php` — phone, vehicle_type, auto-verify, buat Wallet
- `resources/views/pages/auth/register.blade.php` — field telepon & tipe kendaraan
- `app/Models/ChargingSession.php` — fillable `target_soc`/`simulation_speed`, cast int
- `database/factories/ChargingSessionFactory.php` — default `target_soc`/`simulation_speed`
- `routes/web.php` — route halaman baru
- `resources/views/layouts/app/sidebar.blade.php` — item navigasi
- `resources/views/dashboard.blade.php` — dihapus, diganti halaman Livewire
- `database/seeders/DatabaseSeeder.php` — station/charger/kendaraan/paket tambahan

---

### Task 1: Registrasi membuat wallet & memverifikasi email

**Files:**
- Modify: `app/Actions/Fortify/CreateNewUser.php`
- Modify: `resources/views/pages/auth/register.blade.php`
- Test: `tests/Feature/Auth/RegistrationTest.php`

**Interfaces:**
- Consumes: `App\Models\Wallet::forUser(User $user): Wallet`, `App\Concerns\ProfileValidationRules::profileRules()`
- Produces: registrasi menghasilkan `User` dengan `email_verified_at` terisi dan satu baris `wallets`.

- [ ] **Step 1: Write the failing test** (tambahkan ke `tests/Feature/Auth/RegistrationTest.php`)

```php
use App\Models\User;

test('registration creates a wallet and verifies the email', function () {
    $this->post(route('register.store'), [
        'name' => 'Budi Driver',
        'email' => 'budi@example.com',
        'phone' => '081234567890',
        'vehicle_type' => 'mobil',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect();

    $user = User::query()->where('email', 'budi@example.com')->firstOrFail();

    expect($user->email_verified_at)->not->toBeNull()
        ->and($user->phone)->toBe('081234567890')
        ->and($user->wallet)->not->toBeNull()
        ->and((float) $user->wallet->balance_kwh)->toBe(0.0);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="registration creates a wallet"`
Expected: FAIL — `phone`/`wallet` null atau `email_verified_at` null.

- [ ] **Step 3: Implement**

Di `CreateNewUser::create()`, tambahkan aturan opsional dan isi field:

```php
Validator::make($input, [
    ...$this->profileRules(),
    'phone' => ['nullable', 'string', 'max:20'],
    'vehicle_type' => ['nullable', 'string', Rule::enum(VehicleType::class)],
    'password' => $this->passwordRules(),
])->validate();

$user = User::create([
    'name' => $input['name'],
    'email' => $input['email'],
    'password' => $input['password'],
    'phone' => $input['phone'] ?? null,
    'vehicle_type' => $input['vehicle_type'] ?? null,
]);

$user->forceFill(['email_verified_at' => now()])->save();

Wallet::forUser($user);

return $user;
```

Gunakan `Illuminate\Validation\Rule` dan `App\Enums\VehicleType`.

Di `register.blade.php`, tambahkan **sebelum** field password: `flux:input name="phone" label="Nomor HP"` (opsional) dan `flux:select name="vehicle_type" label="Tipe Kendaraan"` berisi opsi `mobil` → "Mobil Listrik", `motor` → "Motor Listrik", nilai default `mobil`.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact tests/Feature/Auth/RegistrationTest.php`
Expected: PASS (semua test registrasi lama tetap lulus).

- [ ] **Step 5: Checkpoint**

Run: `vendor/bin/pint --dirty --format agent && php artisan test --compact tests/Feature/Auth`

---

### Task 2: Kolom simulasi pada sesi pengisian

**Files:**
- Create: `database/migrations/<timestamp>_add_simulation_fields_to_charging_sessions_table.php`
- Modify: `app/Models/ChargingSession.php:35-47` (Fillable), `:58-75` (casts)
- Modify: `database/factories/ChargingSessionFactory.php:25-36`
- Test: `tests/Feature/Charging/SimulatorTest.php` (test skema)

**Interfaces:**
- Produces: kolom `target_soc` (unsignedTinyInteger, default 100) dan `simulation_speed` (unsignedSmallInteger, default 1); properti `int $target_soc`, `int $simulation_speed` pada model.

- [ ] **Step 1: Buat migrasi**

Run: `php artisan make:migration add_simulation_fields_to_charging_sessions_table --table=charging_sessions --no-interaction`

Isi `up()`:

```php
Schema::table('charging_sessions', function (Blueprint $table) {
    $table->unsignedTinyInteger('target_soc')->default(100)->after('service_fee');
    $table->unsignedSmallInteger('simulation_speed')->default(1)->after('target_soc');
});
```

`down()`: `$table->dropColumn(['target_soc', 'simulation_speed']);`

- [ ] **Step 2: Write the failing test**

```php
use App\Models\ChargingSession;

test('a session exposes its simulation settings with integer casts', function () {
    $session = ChargingSession::factory()->create([
        'target_soc' => 90,
        'simulation_speed' => 60,
    ]);

    expect($session->fresh()->target_soc)->toBe(90)
        ->and($session->fresh()->simulation_speed)->toBe(60);
});
```

- [ ] **Step 3: Run test to verify it fails**

Run: `php artisan test --compact --filter="simulation settings"`
Expected: FAIL — kolom tidak ada / nilai null.

- [ ] **Step 4: Implement**

Migrasi: `php artisan migrate --no-interaction`.
Di `#[Fillable([...])]` tambahkan `'target_soc'`, `'simulation_speed'`.
Di `casts()` tambahkan `'target_soc' => 'integer'`, `'simulation_speed' => 'integer'`.
Di `ChargingSessionFactory::definition()` tambahkan `'target_soc' => 100`, `'simulation_speed' => 1`.

- [ ] **Step 5: Run test to verify it passes**

Run: `php artisan test --compact tests/Feature/Charging/SimulatorTest.php`
Expected: PASS.

- [ ] **Step 6: Checkpoint**

Run: `vendor/bin/pint --dirty --format agent && php artisan test --compact --filter="simulation settings"`

---

### Task 3: Simulator EEMBC

**Files:**
- Create: `app/Actions/Charging/ChargingReadings.php`
- Create: `app/Actions/Charging/EembcSimulator.php`
- Modify: `database/factories/ChargingSessionFactory.php` — tambah state `acSlow()`
- Test: `tests/Feature/Charging/SimulatorTest.php`

**Interfaces:**
- Consumes: `ChargingSession` (dengan `started_at`, `simulation_speed`, `target_soc`, `charger.power_kw`, `charger.tariff.charger_type`, `vehicle.battery_capacity_kwh`).
- Produces:
  - `new ChargingReadings(float $soc, float $powerKw, float $energyKwh, float $temperatureCelsius, int $elapsedSeconds)` — properti publik readonly.
  - `EembcSimulator::readingsFor(ChargingSession $session, ?CarbonInterface $at = null): ChargingReadings`
  - `EembcSimulator::simulatedSeconds(ChargingSession $session, ?CarbonInterface $at = null): int`
  - Konstanta `EembcSimulator::START_SOC = 20.0`, `TAPER_START_SOC = 80.0`, `DEFAULT_BATTERY_KWH = 40.0`.

**Algoritma (wajib, karena signature tidak menentukannya):**

```
B  = (float) (vehicle.battery_capacity_kwh ?? 40.0); jika B <= 0 → 40.0
P  = (float) charger.power_kw
h  = simulatedSeconds / 3600  (jam simulasi)
target = target_soc
ac  = ! charger.tariff.charger_type->isDirectCurrent()

energiMaks = B * (target - 20) / 100

jika ac:
    e = min(P * h, energiMaks)
selain itu:
    e1 = B * 0.6            // 20% → 80%
    t1 = e1 / P
    jika h <= t1: e = P * h
    selain itu:
        y = (B / 4) * (1 - exp(-4 * P * (h - t1) / B))
        e = e1 + y
    e = min(e, energiMaks)  // cap pada target SoC (100% → 0.8B)

e   = round(max(0, e), 4)
soc = round(20 + e / B * 100, 2)   // maksimum 100
daya = ac ? P : (soc < 80 ? P : P * (1 - 0.04 * (soc - 80)))
suhu = round(30 + 0.12 * daya + sin(simulatedSeconds / 120) * 1.5, 1)
```

- [ ] **Step 1: Write the failing tests**

```php
use App\Actions\Charging\EembcSimulator;
use App\Models\ChargingSession;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;

function fastSession(int $targetSoc = 100, float $battery = 60): ChargingSession
{
    return ChargingSession::factory()->create([
        'vehicle_id' => Vehicle::factory()->create(['battery_capacity_kwh' => $battery])->id,
        'target_soc' => $targetSoc,
        'simulation_speed' => 60,
        'started_at' => Carbon::parse('2026-11-12 10:00:00'),
        'state' => \App\Enums\SessionState::Charging,
    ]);
}

test('a DC charger holds full power until 80 percent state of charge', function () {
    $session = fastSession();
    $at = Carbon::parse('2026-11-12 10:00:00')->addSeconds(1296); // 21.6 menit nyata x60 = 0.36 jam

    $readings = (new EembcSimulator)->readingsFor($session, $at);

    expect($readings->energyKwh)->toBe(18.0)
        ->and($readings->soc)->toBe(50.0)
        ->and($readings->powerKw)->toBe(50.0)
        ->and($readings->temperatureCelsius)->toEqualWithDelta(36.0, 2.0);
});

test('a DC charger tapers to 20 percent power at full battery', function () {
    $session = fastSession();
    $at = Carbon::parse('2026-11-12 10:00:00')->addSeconds(5000); // jauh melewati titik penuh

    $readings = (new EembcSimulator)->readingsFor($session, $at);

    expect($readings->energyKwh)->toBe(48.0)
        ->and($readings->soc)->toBe(100.0)
        ->and($readings->powerKw)->toEqualWithDelta(10.0, 0.5);
});

test('energy never exceeds the target state of charge', function () {
    $session = fastSession(targetSoc: 80);

    $readings = (new EembcSimulator)->readingsFor(
        $session,
        Carbon::parse('2026-11-12 10:00:00')->addHours(20),
    );

    expect($readings->energyKwh)->toBe(36.0)
        ->and($readings->soc)->toBe(80.0);
});

test('an AC charger charges at constant power', function () {
    $session = ChargingSession::factory()->acSlow()->create([
        'vehicle_id' => Vehicle::factory()->motorcycle()->create()->id,
        'simulation_speed' => 60,
        'started_at' => Carbon::parse('2026-11-12 10:00:00'),
    ]);

    $readings = (new EembcSimulator)->readingsFor($session, Carbon::parse('2026-11-12 10:01:00'));

    expect($readings->powerKw)->toBe(3.3)
        ->and($readings->energyKwh)->toBe(3.3);
});

test('a vehicle without a battery capacity falls back to a default', function () {
    $session = fastSession();
    $session->vehicle->forceFill(['battery_capacity_kwh' => null])->save();

    $readings = (new EembcSimulator)->readingsFor($session, Carbon::parse('2026-11-12 10:10:00'));

    expect($readings->energyKwh)->toBeGreaterThan(0.0)
        ->and(is_nan($readings->soc))->toBeFalse();
});
```

Catatan: `ChargingSession` factory default memakai `Charger::factory()` DC fast 50 kW dan `Vehicle::factory()` 44 kWh — jadi tiap test menetapkan `vehicle_id` eksplisit. Tambahkan state `acSlow()` pada `ChargingSessionFactory` bila belum ada (charger AC slow 3,3 kW + tariff ac slow).

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --compact tests/Feature/Charging/SimulatorTest.php`
Expected: FAIL — class `EembcSimulator` tidak ada.

- [ ] **Step 3: Implement**

Buat `ChargingReadings` sebagai `final readonly class` dengan konstruktor promosi 5 properti di atas.

Buat `EembcSimulator`:

```php
public function simulatedSeconds(ChargingSession $session, ?CarbonInterface $at = null): int

public function readingsFor(ChargingSession $session, ?CarbonInterface $at = null): ChargingReadings
```

`simulatedSeconds` = `max(0, (int) round($at->diffInSeconds($session->started_at ?? $at) * max(1, $session->simulation_speed)))`. `readingsFor` memanggil `$session->loadMissing(['charger.tariff', 'vehicle'])` lalu menerapkan algoritma di atas. Baterai diambil `(float) ($session->vehicle?->battery_capacity_kwh ?? self::DEFAULT_BATTERY_KWH)`, dan jika `<= 0` diganti `DEFAULT_BATTERY_KWH`.

Tambahkan state `acSlow()` pada `ChargingSessionFactory`:

```php
public function acSlow(): static
{
    return $this->state(fn (array $attributes) => [
        'charger_id' => Charger::factory()->acSlow()->state([
            'tariff_id' => Tariff::factory()->acSlow(),
        ]),
    ]);
}
```

Pastikan `TariffFactory` punya state `acSlow()` (charger_type `ac_slow`, harga sesuai tarif AC). Bila belum ada, tambahkan dengan pola yang sama seperti state tarif lain di factory tersebut.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test --compact tests/Feature/Charging/SimulatorTest.php`
Expected: PASS (6 test).

- [ ] **Step 5: Checkpoint**

Run: `vendor/bin/pint --dirty --format agent && php artisan test --compact tests/Feature/Charging`

---

### Task 4: Aksi mulai sesi pengisian

**Files:**
- Create: `app/Actions/Charging/StartChargingSession.php`
- Test: `tests/Feature/Charging/StartChargingSessionTest.php`

**Interfaces:**
- Consumes: `Charger` (`status`, `tariff`, `connector_type`), `Vehicle` (`user_id`, `connector_type`), `Wallet::forUser()`, `SessionState`, `ChargerStatus`.
- Produces: `StartChargingSession::handle(User $user, Charger $charger, Vehicle $vehicle, int $targetSoc = 100, int $simulationSpeed = 1): ChargingSession`

- [ ] **Step 1: Write the failing tests**

```php
use App\Actions\Charging\StartChargingSession;
use App\Enums\ChargerStatus;
use App\Enums\ConnectorType;
use App\Enums\SessionState;
use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Validation\ValidationException;

function startableCharger(): Charger
{
    return Charger::factory()->create(['status' => ChargerStatus::Available]);
}

test('starting a session snapshots the tariff and reserves the charger', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->create(['user_id' => $user->id, 'connector_type' => ConnectorType::Ccs2]);
    $charger = startableCharger();

    $session = (new StartChargingSession)->handle($user, $charger, $vehicle, 90, 60);

    expect($session->state)->toBe(SessionState::Charging)
        ->and($session->target_soc)->toBe(90)
        ->and($session->simulation_speed)->toBe(60)
        ->and((float) $session->price_per_kwh)->toBe((float) $charger->tariff->energy_price_per_kwh)
        ->and($session->service_fee)->toBe($charger->tariff->service_fee)
        ->and($session->started_at)->not->toBeNull()
        ->and($session->reference)->toStartWith('TRX-')
        ->and($charger->fresh()->status)->toBe(ChargerStatus::Charging);
});

test('a charger that is not available cannot be started', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->create(['user_id' => $user->id]);

    expect(fn () => (new StartChargingSession)->handle(
        $user,
        Charger::factory()->create(['status' => ChargerStatus::Offline]),
        $vehicle,
    ))->toThrow(ValidationException::class);
});

test('a charger with an incompatible connector is rejected', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->motorcycle()->create(['user_id' => $user->id]);
    $charger = Charger::factory()->create([
        'status' => ChargerStatus::Available,
        'connector_type' => ConnectorType::Ccs2,
    ]);

    expect(fn () => (new StartChargingSession)->handle($user, $charger, $vehicle))
        ->toThrow(ValidationException::class);
});

test('a charger cannot host two running sessions', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->create(['user_id' => $user->id]);
    $charger = startableCharger();

    (new StartChargingSession)->handle($user, $charger, $vehicle);

    expect(fn () => (new StartChargingSession)->handle($user, $charger->fresh(), $vehicle))
        ->toThrow(ValidationException::class);

    expect(ChargingSession::running()->count())->toBe(1);
});

test('a driver cannot charge a vehicle they do not own', function () {
    $user = User::factory()->create();
    $foreignVehicle = Vehicle::factory()->create();

    expect(fn () => (new StartChargingSession)->handle($user, startableCharger(), $foreignVehicle))
        ->toThrow(ValidationException::class);
});
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --compact tests/Feature/Charging/StartChargingSessionTest.php`
Expected: FAIL — class tidak ada.

- [ ] **Step 3: Implement `StartChargingSession`**

Urutan validasi (semua melempar `ValidationException::withMessages(['charger' => '...'])`, kecuali yang jelas lain):

1. `$vehicle->user_id === $user->getKey()` → "Kendaraan ini bukan milik Anda."
2. `$vehicle->connector_type === null || $vehicle->connector_type === $charger->connector_type` → "Konektor kendaraan tidak cocok dengan charger ini."
3. `$charger->status === ChargerStatus::Available` → "Charger sedang tidak tersedia."
4. `! $charger->chargingSessions()->running()->exists()` → "Charger ini sedang digunakan."
5. `$targetSoc` di antara 20 dan 100 → "Target pengisian tidak valid."
6. `$simulationSpeed` di antara 1 dan 120 → "Kecepatan simulasi tidak valid."

Lalu dalam `DB::transaction`: muat `$charger->loadMissing('tariff')`, buat `ChargingSession` dengan `reference` = `'TRX-'.now()->format('Ymd').'-'.str_pad((string) (ChargingSession::query()->whereDate('created_at', today())->count() + 1), 4, '0', STR_PAD_LEFT)`, `state` Charging, `payment_status` Unpaid, `meter_start_kwh` 0, `price_per_kwh` & `service_fee` dari tarif, `vehicle_id`, `station_id`, `tariff_id`, `target_soc`, `simulation_speed`, `started_at` now. Set `$charger->forceFill(['status' => ChargerStatus::Charging])->save()`. Jika reference bentrok (unique), ulangi dengan suffix `random_int(1000, 9999)`.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test --compact tests/Feature/Charging/StartChargingSessionTest.php`
Expected: PASS (5 test).

- [ ] **Step 5: Checkpoint**

Run: `vendor/bin/pint --dirty --format agent && php artisan test --compact tests/Feature/Charging`

---

### Task 5: Aksi berhenti & billing

**Files:**
- Create: `app/Actions/Charging/StopChargingSession.php`
- Test: `tests/Feature/Charging/StopChargingSessionTest.php`

**Interfaces:**
- Consumes: `EembcSimulator::readingsFor()`, `ChargingSession::applyBilling(float)`, `ChargingSession::requiredTokens()`, `Wallet::forUser()`, `InsufficientWalletBalance`.
- Produces: `StopChargingSession::handle(ChargingSession $session): ChargingSession`

- [ ] **Step 1: Write the failing tests**

```php
use App\Actions\Charging\StartChargingSession;
use App\Actions\Charging\StopChargingSession;
use App\Enums\ChargerStatus;
use App\Enums\PaymentStatus;
use App\Enums\SessionState;
use App\Enums\WalletTransactionType;
use App\Models\Charger;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Wallet;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

function runningSessionFor(User $user, float $balanceKwh): \App\Models\ChargingSession
{
    Wallet::forUser($user)->credit($balanceKwh, reference: 'TEST');
    $vehicle = Vehicle::factory()->create(['user_id' => $user->id]);

    return (new StartChargingSession)->handle($user, Charger::factory()->create(), $vehicle, 100, 60);
}

test('stopping a session finalizes the bill and debits the wallet', function () {
    Carbon::setTestNow('2026-11-12 10:00:00');
    $user = User::factory()->create();
    $session = runningSessionFor($user, 100);

    Carbon::setTestNow('2026-11-12 10:00:22'); // 22 menit simulasi → 18,33 kWh
    $stopped = (new StopChargingSession)->handle($session);

    expect($stopped->state)->toBe(SessionState::Completed)
        ->and($stopped->payment_status)->toBe(PaymentStatus::Paid)
        ->and($stopped->ended_at)->not->toBeNull()
        ->and($stopped->energy_kwh)->toBeGreaterThan(0)
        ->and($stopped->total_cost)->toBe($stopped->cost_energy + $stopped->cost_service)
        ->and((float) $stopped->tokens_deducted)->toEqualWithDelta($stopped->requiredTokens(), 0.0001)
        ->and((float) $user->wallet->fresh()->balance_kwh)
            ->toEqualWithDelta(100 - $stopped->requiredTokens(), 0.0001)
        ->and($session->charger->fresh()->status)->toBe(ChargerStatus::Available);

    expect($user->wallet->transactions()->first()->type)->toBe(WalletTransactionType::Deduction);

    Carbon::setTestNow();
});

test('a session stops as unpaid when the wallet cannot cover the bill', function () {
    Carbon::setTestNow('2026-11-12 10:00:00');
    $user = User::factory()->create();
    $session = runningSessionFor($user, 0.5);

    Carbon::setTestNow('2026-11-12 10:00:22');
    $stopped = (new StopChargingSession)->handle($session);

    expect($stopped->payment_status)->toBe(PaymentStatus::Unpaid)
        ->and((float) $stopped->tokens_deducted)->toBe(0.0)
        ->and((float) $user->wallet->fresh()->balance_kwh)->toBe(0.5);

    Carbon::setTestNow();
});

test('stopping immediately still charges the service fee', function () {
    Carbon::setTestNow('2026-11-12 10:00:00');
    $user = User::factory()->create();
    $session = runningSessionFor($user, 100);

    $stopped = (new StopChargingSession)->handle($session);

    expect((float) $stopped->energy_kwh)->toBe(0.0)
        ->and($stopped->cost_energy)->toBe(0)
        ->and($stopped->cost_service)->toBeGreaterThan(0)
        ->and($stopped->requiredTokens())->toBeGreaterThan(0.0)
        ->and($stopped->payment_status)->toBe(PaymentStatus::Paid);

    Carbon::setTestNow();
});

test('stopping a finished session does nothing', function () {
    Carbon::setTestNow('2026-11-12 10:00:00');
    $user = User::factory()->create();
    $session = runningSessionFor($user, 100);

    Carbon::setTestNow('2026-11-12 10:00:22');
    (new StopChargingSession)->handle($session);

    expect(fn () => (new StopChargingSession)->handle($session->fresh()))
        ->toThrow(ValidationException::class);

    Carbon::setTestNow();
});
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --compact tests/Feature/Charging/StopChargingSessionTest.php`
Expected: FAIL — class tidak ada.

- [ ] **Step 3: Implement `StopChargingSession`**

```php
public function handle(ChargingSession $session): ChargingSession
```

1. Bila `! $session->isRunning()` → `ValidationException::withMessages(['session' => 'Sesi ini sudah berakhir.'])`.
2. Ambil `$readings = (new EembcSimulator)->readingsFor($session)`.
3. `$session->applyBilling($readings->energyKwh);`
4. Dalam `DB::transaction`: `forceFill(['state' => SessionState::Completed, 'ended_at' => now(), 'payment_status' => PaymentStatus::Unpaid])->save()`, set charger kembali `ChargerStatus::Available`.
5. Di luar transaksi DB utama, coba `Wallet::forUser($session->user)->debit($session->requiredTokens(), WalletTransactionType::Deduction, $session->reference, 'Pemakaian SPKLU '.$session->reference)` di dalam `try/catch (InsufficientWalletBalance)`. Bila berhasil: `forceFill(['payment_status' => PaymentStatus::Paid, 'tokens_deducted' => $session->requiredTokens()])->save()`. Bila gagal: biarkan `Unpaid` dan `tokens_deducted` 0.
6. Kembalikan `$session` yang sudah di-`refresh()`.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test --compact tests/Feature/Charging/StopChargingSessionTest.php`
Expected: PASS (3 test).

- [ ] **Step 5: Checkpoint**

Run: `vendor/bin/pint --dirty --format agent && php artisan test --compact tests/Feature/Charging`

---

### Task 6: Aksi pelunasan sesi tertunggak

**Files:**
- Create: `app/Actions/Charging/SettleChargingSession.php`
- Test: `tests/Feature/Charging/SettleChargingSessionTest.php`

**Interfaces:**
- Produces: `SettleChargingSession::handle(ChargingSession $session): ChargingSession`

- [ ] **Step 1: Write the failing tests**

```php
use App\Actions\Charging\SettleChargingSession;
use App\Enums\PaymentStatus;
use App\Models\ChargingSession;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Validation\ValidationException;

test('an unpaid session can be settled after a top up', function () {
    $user = User::factory()->create();
    Wallet::forUser($user)->credit(100);
    $session = ChargingSession::factory()->completed(30)->create([
        'user_id' => $user->id,
        'payment_status' => PaymentStatus::Unpaid,
        'tokens_deducted' => 0,
    ]);
    $session->applyBilling(30);
    $session->forceFill(['payment_status' => PaymentStatus::Unpaid, 'tokens_deducted' => 0])->save();

    $paid = (new SettleChargingSession)->handle($session->fresh());

    expect($paid->payment_status)->toBe(PaymentStatus::Paid)
        ->and((float) $paid->tokens_deducted)->toEqualWithDelta($paid->requiredTokens(), 0.0001)
        ->and((float) $user->wallet->fresh()->balance_kwh)->toBeLessThan(100);
});

test('a session cannot be settled twice', function () {
    $session = ChargingSession::factory()->completed(30)->create();

    expect(fn () => (new SettleChargingSession)->handle($session))
        ->toThrow(ValidationException::class);
});

test('settling fails when the wallet is still short', function () {
    $user = User::factory()->create();
    $session = ChargingSession::factory()->completed(30)->create(['user_id' => $user->id]);
    $session->forceFill(['payment_status' => PaymentStatus::Unpaid, 'tokens_deducted' => 0])->save();

    expect(fn () => (new SettleChargingSession)->handle($session->fresh()))
        ->toThrow(\App\Exceptions\InsufficientWalletBalance::class);
});
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --compact tests/Feature/Charging/SettleChargingSessionTest.php`
Expected: FAIL — class tidak ada.

- [ ] **Step 3: Implement**

Guard: `$session->payment_status === PaymentStatus::Paid` → `ValidationException::withMessages(['session' => 'Sesi ini sudah dibayar.'])`. Lalu debit `requiredTokens()` dari wallet (biarkan `InsufficientWalletBalance` naik), `forceFill(['payment_status' => PaymentStatus::Paid, 'tokens_deducted' => $session->requiredTokens()])->save()`, kembalikan `$session->refresh()`.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test --compact tests/Feature/Charging/SettleChargingSessionTest.php`
Expected: PASS (3 test).

- [ ] **Step 5: Checkpoint**

Run: `vendor/bin/pint --dirty --format agent && php artisan test --compact tests/Feature/Charging`

---

### Task 7: Aksi top up token (simulasi)

**Files:**
- Create: `app/Actions/Wallet/PurchaseTokenPack.php`
- Test: `tests/Feature/Wallet/PurchaseTokenPackTest.php`

**Interfaces:**
- Consumes: `TokenPack::total_kwh`, `Wallet::forUser()`, `TopupStatus`, `WalletTransactionType`.
- Produces: `PurchaseTokenPack::handle(User $user, TokenPack $pack, string $paymentMethod = 'qris'): Topup`

- [ ] **Step 1: Write the failing test**

```php
use App\Actions\Wallet\PurchaseTokenPack;
use App\Enums\TopupStatus;
use App\Enums\WalletTransactionType;
use App\Models\TokenPack;
use App\Models\User;

test('purchasing a token pack credits the wallet and marks the top up paid', function () {
    $user = User::factory()->create();
    $pack = TokenPack::factory()->create([
        'price_idr' => 50000,
        'energy_kwh' => 20,
        'bonus_kwh' => 1,
    ]);

    $topup = (new PurchaseTokenPack)->handle($user, $pack, 'qris');

    expect($topup->status)->toBe(TopupStatus::Paid)
        ->and($topup->amount_idr)->toBe(50000)
        ->and((float) $topup->tokens_granted)->toBe(21.0)
        ->and($topup->paid_at)->not->toBeNull()
        ->and($topup->payment_method)->toBe('qris')
        ->and($topup->reference)->toStartWith('TOPUP-')
        ->and((float) $user->wallet->fresh()->balance_kwh)->toBe(21.0)
        ->and($user->wallet->transactions()->first()->type)->toBe(WalletTransactionType::Topup);
});

test('an inactive token pack cannot be purchased', function () {
    $user = User::factory()->create();
    $pack = TokenPack::factory()->create(['is_active' => false]);

    expect(fn () => (new PurchaseTokenPack)->handle($user, $pack))
        ->toThrow(\Illuminate\Validation\ValidationException::class);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/Wallet/PurchaseTokenPackTest.php`
Expected: FAIL — class tidak ada.

- [ ] **Step 3: Implement**

Guard `! $pack->is_active` → `ValidationException::withMessages(['pack' => 'Paket ini tidak tersedia.'])`. Dalam `DB::transaction`: buat `Topup` dengan `reference` `'TOPUP-'.strtoupper(Str::random(8))`, `amount_idr` `$pack->price_idr`, `tokens_granted` `$pack->total_kwh`, `status` Paid, `payment_method`, `paid_at` now, `expires_at` now; lalu `Wallet::forUser($user)->credit($pack->total_kwh, WalletTransactionType::Topup, $topup->reference, 'Top up '.$pack->name)`. Tambahkan `use Illuminate\Support\Str;` dan `use Illuminate\Support\Facades\DB;`.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact tests/Feature/Wallet/PurchaseTokenPackTest.php`
Expected: PASS (2 test).

- [ ] **Step 5: Checkpoint**

Run: `vendor/bin/pint --dirty --format agent && php artisan test --compact tests/Feature/Wallet`

---

### Task 8: Route & halaman `/stations`

**Files:**
- Modify: `routes/web.php`
- Create: `resources/views/pages/stations/⚡index.blade.php`
- Test: `tests/Feature/Pages/PagesAccessTest.php`

**Interfaces:**
- Produces: route `stations.index` → `/stations`; komponen `pages::stations.index`.
- Menggunakan: `StartChargingSession::handle()` dengan argumen dari properti publik.

- [ ] **Step 1: Write the failing test**

```php
use App\Models\Charger;
use App\Models\User;

test('a driver can open the station picker', function () {
    $user = User::factory()->create();
    $charger = Charger::factory()->create();

    $this->actingAs($user)
        ->get(route('stations.index'))
        ->assertOk()
        ->assertSee($charger->station->name)
        ->assertSee($charger->code);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="station picker"`
Expected: FAIL — route tidak terdefinisi.

- [ ] **Step 3: Implement halaman & route**

Di `routes/web.php`, dalam grup `['auth', 'verified']` tambahkan:

```php
Route::livewire('stations', 'pages::stations.index')->name('stations.index');
```

Komponen SFC: properti publik `?int $chargerId`, `?int $vehicleId`, `int $targetSoc = 100`, `int $simulationSpeed = 1`. `mount()` mengisi `$vehicleId` dari kendaraan primary user. `chargers()` (computed) = `Charger::query()->with(['station', 'tariff'])->whereIn('station_id', Station::query()->active()->select('id'))->get()`. Render kartu per station berisi daftar charger dengan `code`, tipe, `power_kw`, status badge, dan tarif; pilih kendaraan dari `auth()->user()->vehicles`; pilih target SoC (80/90/100); pilih kecepatan (1x/60x). Tombol "Mulai Pengisian" memanggil `start()` yang menjalankan `StartChargingSession` lalu `$this->redirect(route('charging.show', $session), navigate: true)`. Bila user belum punya kendaraan, tampilkan CTA ke `route('garage.index')`.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter="station picker"`
Expected: PASS.

- [ ] **Step 5: Checkpoint**

Run: `vendor/bin/pint --dirty --format agent && php artisan test --compact tests/Feature/Pages`

---

### Task 9: Halaman `/charge/{session}` (dashboard live)

**Files:**
- Create: `resources/views/pages/charging/⚡show.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Pages/PagesAccessTest.php`

**Interfaces:**
- Consumes: `EembcSimulator::readingsFor()` (tick), `ChargingSession::applyBilling()`, `StopChargingSession::handle()`.
- Produces: route `charging.show` → `/charge/{session}`; `wire:poll.1s="tick"`.

- [ ] **Step 1: Write the failing tests**

```php
use App\Enums\SessionState;
use App\Models\ChargingSession;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Carbon;

test('the charging dashboard shows live readings for the running session', function () {
    $user = User::factory()->create();
    $session = ChargingSession::factory()->charging()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('charging.show', $session))
        ->assertOk()
        ->assertSee('EEMBC')
        ->assertSee($session->charger->code);
});

test('a session that already finished redirects to the receipt', function () {
    $user = User::factory()->create();
    $session = ChargingSession::factory()->completed()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('charging.show', $session))
        ->assertRedirect(route('charging.receipt', $session));
});

test('a driver cannot watch another driver session', function () {
    $session = ChargingSession::factory()->charging()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('charging.show', $session))
        ->assertForbidden();
});

test('the dashboard auto stops when the target state of charge is reached', function () {
    Carbon::setTestNow('2026-11-12 10:00:00');
    $user = User::factory()->create();
    Wallet::forUser($user)->credit(100);
    $session = ChargingSession::factory()->charging()->create([
        'user_id' => $user->id,
        'target_soc' => 30,
        'simulation_speed' => 60,
        'started_at' => Carbon::parse('2026-11-12 10:00:00'),
    ]);

    Carbon::setTestNow('2026-11-12 10:01:00'); // 1 menit nyata → 1 jam simulasi → SoC melewati 30%
    \Livewire\Livewire::test('pages::charging.show', ['session' => $session])
        ->call('tick');

    expect($session->fresh()->state)->toBe(SessionState::Completed);

    Carbon::setTestNow();
});
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter="charging dashboard"`
Expected: FAIL — route tidak terdefinisi.

- [ ] **Step 3: Implement**

Route: `Route::livewire('charge/{session}', 'pages::charging.show')->name('charging.show');`

Komponen: properti publik `public ChargingSession $session;`. `mount(ChargingSession $session)` → `abort_unless($session->user_id === auth()->id(), 403)`; jika `! $session->isRunning()` → `redirect(route('charging.receipt', $session))`. `readings()` (computed) → `(new EembcSimulator)->readingsFor($this->session)`. `tick()` mengambil readings yang sama, `$this->session->applyBilling($readings->energyKwh)` lalu `$this->session->save()`, dan auto-stop bila `$readings->soc >= $this->session->target_soc` atau `$this->session->requiredTokens() >= (float) Wallet::forUser(auth()->user())->balance_kwh` → jalankan `StopChargingSession::handle($this->session)` lalu `$this->redirect(route('charging.receipt', $this->session), navigate: true)`. `stop()` memanggil `StopChargingSession::handle($this->session)` lalu redirect ke struk. Catatan: `applyBilling()` tidak diubah; komponen yang memanggil `save()`.

Render: header "ONLINE · EEMBC ACTIVE · {code}", lingkaran SoC (SVG), grid metrik (daya kW, energi kWh, suhu °C, durasi `H:i:s`), estimasi biaya (`cost_energy + cost_service` dari snapshot), saldo token, dan tombol merah "Hentikan Pengisian".

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test --compact --filter="charging dashboard" && php artisan test --compact --filter="finished redirects"`
Expected: PASS.

- [ ] **Step 5: Checkpoint**

Run: `vendor/bin/pint --dirty --format agent && php artisan test --compact tests/Feature/Pages`

---

### Task 10: Halaman struk `/receipt/{session}`

**Files:**
- Create: `resources/views/pages/charging/⚡receipt.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Pages/PagesAccessTest.php`

**Interfaces:**
- Consumes: `SettleChargingSession::handle()`.
- Produces: route `charging.receipt` → `/receipt/{session}`.

- [ ] **Step 1: Write the failing test**

```php
use App\Enums\PaymentStatus;
use App\Models\ChargingSession;
use App\Models\User;
use App\Models\Wallet;

test('the receipt lists the billing breakdown and can settle an unpaid session', function () {
    $user = User::factory()->create();
    $session = ChargingSession::factory()->completed(30)->create(['user_id' => $user->id]);
    $session->forceFill(['payment_status' => PaymentStatus::Unpaid, 'tokens_deducted' => 0])->save();

    $this->actingAs($user)
        ->get(route('charging.receipt', $session))
        ->assertOk()
        ->assertSee($session->reference)
        ->assertSee('Belum Dibayar');

    Wallet::forUser($user)->credit(200);

    \Livewire\Livewire::test('pages::charging.receipt', ['session' => $session])
        ->call('settle')
        ->assertHasNoErrors();

    expect($session->fresh()->payment_status)->toBe(PaymentStatus::Paid);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="receipt lists"`
Expected: FAIL — route tidak terdefinisi.

- [ ] **Step 3: Implement**

Route: `Route::livewire('receipt/{session}', 'pages::charging.receipt')->name('charging.receipt');`

Komponen: `mount()` cek kepemilikan (403). `settle()` memanggil `SettleChargingSession`, menangkap `InsufficientWalletBalance` menjadi `Flux::toast(variant: 'danger', ...)`. Render: nomor transaksi, metode bayar (kolom `payment_method` pada sesi tidak ada — tampilkan "QRIS / E-Wallet (simulasi)" statis), kWh, harga per kWh, biaya energi, service fee, total, status badge, tombol "Bayar Sekarang" hanya bila `Unpaid`, dan tautan "Top Up" ke `wallet.index` serta "Isi Daya Lagi" ke `stations.index`.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter="receipt lists"`
Expected: PASS.

- [ ] **Step 5: Checkpoint**

Run: `vendor/bin/pint --dirty --format agent && php artisan test --compact tests/Feature/Pages`

---

### Task 11: Halaman `/wallet`

**Files:**
- Create: `resources/views/pages/wallet/⚡index.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Pages/PagesAccessTest.php`

**Interfaces:**
- Consumes: `PurchaseTokenPack::handle()`.
- Produces: route `wallet.index` → `/wallet`.

- [ ] **Step 1: Write the failing test**

```php
use App\Models\TokenPack;
use App\Models\User;

test('a driver can buy a token pack from the wallet page', function () {
    $user = User::factory()->create();
    $pack = TokenPack::factory()->create(['energy_kwh' => 20, 'bonus_kwh' => 1, 'price_idr' => 50000]);

    $this->actingAs($user)->get(route('wallet.index'))
        ->assertOk()
        ->assertSee($pack->name);

    \Livewire\Livewire::test('pages::wallet.index')
        ->set('selectedPackId', $pack->id)
        ->call('purchase')
        ->assertHasNoErrors();

    expect((float) $user->wallet->fresh()->balance_kwh)->toBe(21.0);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="token pack from the wallet"`
Expected: FAIL — route tidak terdefinisi.

- [ ] **Step 3: Implement**

Route: `Route::livewire('wallet', 'pages::wallet.index')->name('wallet.index');`

Komponen: properti `?int $selectedPackId`, `string $paymentMethod = 'qris'`. `packs()` computed = `TokenPack::query()->active()->orderBy('sort_order')->get()`. `purchase()` validasi `selectedPackId` ada & aktif, panggil `PurchaseTokenPack`, `Flux::toast(variant: 'success', text: 'Top up berhasil (simulasi).')`, reset `selectedPackId`. Render: kartu saldo kWh, grid paket, pilihan metode (QRIS / E-Wallet), tombol "Bayar (Simulasi)", dan tabel 10 transaksi wallet terakhir (`type`, `amount_kwh`, `balance_after`, `created_at`).

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter="token pack from the wallet"`
Expected: PASS.

- [ ] **Step 5: Checkpoint**

Run: `vendor/bin/pint --dirty --format agent && php artisan test --compact tests/Feature/Pages`

---

### Task 12: Halaman `/history`

**Files:**
- Create: `resources/views/pages/history/⚡index.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Pages/PagesAccessTest.php`

**Interfaces:**
- Produces: route `history.index` → `/history`.

- [ ] **Step 1: Write the failing test**

```php
use App\Models\ChargingSession;
use App\Models\User;

test('the history page lists the driver charging sessions', function () {
    $user = User::factory()->create();
    $session = ChargingSession::factory()->completed(30)->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('history.index'))
        ->assertOk()
        ->assertSee($session->reference);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="history page lists"`
Expected: FAIL.

- [ ] **Step 3: Implement**

Route: `Route::livewire('history', 'pages::history.index')->name('history.index');`
Komponen: `sessions()` = `auth()->user()->chargingSessions()->with(['station', 'charger'])->latest('id')->paginate(10)`. Render tabel: tanggal, referensi (taut ke struk), station, charger, kWh, total, status bayar, status sesi.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter="history page lists"`
Expected: PASS.

- [ ] **Step 5: Checkpoint**

Run: `vendor/bin/pint --dirty --format agent && php artisan test --compact tests/Feature/Pages`

---

### Task 13: Halaman `/garage`

**Files:**
- Create: `resources/views/pages/garage/⚡index.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Pages/PagesAccessTest.php`

**Interfaces:**
- Produces: route `garage.index` → `/garage`; aksi `add()`, `remove(int $vehicleId)`, `makePrimary(int $vehicleId)`.

- [ ] **Step 1: Write the failing tests**

```php
use App\Models\User;
use App\Models\Vehicle;

test('a driver can add a vehicle to the garage', function () {
    $user = User::factory()->create();

    \Livewire\Livewire::test('pages::garage.index')
        ->set('name', 'Ioniq 5')
        ->set('type', 'mobil')
        ->set('batteryCapacityKwh', 72.6)
        ->set('connectorType', 'ccs2')
        ->call('add')
        ->assertHasNoErrors();

    expect($user->vehicles()->count())->toBe(1)
        ->and($user->vehicles()->first()->connector_type->value)->toBe('ccs2');
});

test('a driver cannot remove another driver vehicle', function () {
    $user = User::factory()->create();
    $foreign = Vehicle::factory()->create();

    \Livewire\Livewire::test('pages::garage.index')
        ->call('remove', $foreign->id)
        ->assertStatus(403);
});
```

Catatan: `Livewire::test()` perlu `$this->actingAs($user)` lebih dulu.

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter="add a vehicle to the garage"`
Expected: FAIL.

- [ ] **Step 3: Implement**

Route: `Route::livewire('garage', 'pages::garage.index')->name('garage.index');`
Komponen: properti `name`, `type` (default `mobil`), `brand`, `model`, `plateNumber`, `batteryCapacityKwh`, `connectorType`. `add()` validasi (`type` in `VehicleType`, `connectorType` in `ConnectorType`, `batteryCapacityKwh` numeric 0.5–200) lalu `auth()->user()->vehicles()->create([...])`; kendaraan pertama otomatis `is_primary = true`. `remove()` dan `makePrimary()` mencari lewat relasi `auth()->user()->vehicles()->findOrFail($id)` sehingga kendaraan asing menghasilkan 404/403 — gunakan `abort_unless` eksplisit agar 403. Render: daftar kendaraan dengan badge primary, form tambah kendaraan.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test --compact tests/Feature/Pages`
Expected: PASS.

- [ ] **Step 5: Checkpoint**

Run: `vendor/bin/pint --dirty --format agent && php artisan test --compact tests/Feature/Pages`

---

### Task 14: Halaman `/operator`

**Files:**
- Create: `resources/views/pages/operator/⚡index.blade.php`
- Create: `resources/views/components/stat-card.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Pages/PagesAccessTest.php`

**Interfaces:**
- Consumes: `Station::owned()` tidak ada — pakai `Station::query()->where('owner_id', ...)`; `ChargingSession::running()`.
- Produces: route `operator.index` → `/operator`; komponen `<x-stat-card :label :value :hint />`.

- [ ] **Step 1: Write the failing tests**

```php
use App\Models\ChargingSession;
use App\Models\Station;
use App\Models\User;

test('an owner sees only their own stations on the operator dashboard', function () {
    $owner = User::factory()->owner()->create();
    $own = Station::factory()->create(['owner_id' => $owner->id, 'name' => 'Indomaret Gejayan']);
    $other = Station::factory()->create(['name' => 'Alfamart Lain']);

    $this->actingAs($owner)->get(route('operator.index'))
        ->assertOk()
        ->assertSee('Indomaret Gejayan')
        ->assertDontSee('Alfamart Lain');
});

test('an admin sees every station', function () {
    $admin = User::factory()->admin()->create();
    $station = Station::factory()->create(['name' => 'Circle K Rest Area']);

    $this->actingAs($admin)->get(route('operator.index'))
        ->assertOk()
        ->assertSee('Circle K Rest Area');
});

test('a driver cannot open the operator dashboard', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('operator.index'))
        ->assertForbidden();
});
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter="operator dashboard"`
Expected: FAIL — route tidak terdefinisi.

- [ ] **Step 3: Implement**

Route: `Route::livewire('operator', 'pages::operator.index')->name('operator.index');`

Komponen: `mount()` → `abort_unless(auth()->user()->isOwner() || auth()->user()->isAdmin(), 403)`. Basis query station: `$query = Station::query()->with('chargers'); if (! auth()->user()->isAdmin()) { $query->where('owner_id', auth()->id()); }`. KPI (computed): total charger, charger tersedia, sesi berjalan, kWh hari ini (`chargingSessions()->whereDate('ended_at', today())->sum('energy_kwh')`), pendapatan hari ini (`sum('total_cost')`), sesi belum dibayar. Alert: charger berstatus `Offline`/`Maintenance`, sesi `Unpaid`, sesi berjalan dengan `started_at` lebih dari 2 jam lalu. Render `<x-stat-card>` grid + tabel charger (station, code, tipe, daya, status, sesi aktif) + tabel 10 sesi terakhir.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test --compact --filter="operator dashboard"`
Expected: PASS.

- [ ] **Step 5: Checkpoint**

Run: `vendor/bin/pint --dirty --format agent && php artisan test --compact tests/Feature/Pages`

---

### Task 15: Dashboard utama & navigasi

**Files:**
- Modify: `routes/web.php:8-10`
- Create: `resources/views/pages/⚡dashboard.blade.php`
- Delete: `resources/views/dashboard.blade.php`
- Modify: `resources/views/layouts/app/sidebar.blade.php:13-31`
- Test: `tests/Feature/DashboardTest.php` (tidak diubah — harus tetap lulus)

**Interfaces:**
- Produces: route `dashboard` sekarang menunjuk `pages::dashboard`.

- [ ] **Step 1: Implement route & halaman**

Ganti `Route::view('dashboard', 'dashboard')` menjadi `Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');` dan hapus `resources/views/dashboard.blade.php`.

Komponen dashboard: sapaan + saldo kWh, kartu sesi aktif (tautan ke `charging.show`) bila ada, kartu saldo (tautan `wallet.index`), kendaraan utama (tautan `garage.index`), 5 sesi terakhir (tautan `history.index`), dan CTA "Mulai Isi Daya" ke `stations.index`.

- [ ] **Step 2: Perbarui sidebar**

Di `flux:sidebar.nav` grup "Platform", ganti isinya menjadi item: Dashboard (`dashboard`), Isi Daya (`stations.index`), Dompet (`wallet.index`), Riwayat (`history.index`), Garasi (`garage.index`), dan Operator (`operator.index`) yang dibungkus `@if(auth()->user()->isOwner() || auth()->user()->isAdmin())`. Hapus item Repository/Documentation beserta grup navigasi kedua.

- [ ] **Step 3: Run existing tests**

Run: `php artisan test --compact tests/Feature/DashboardTest.php tests/Feature/Pages`
Expected: PASS — guest tetap diarahkan ke login, user terautentikasi mendapat 200.

- [ ] **Step 4: Checkpoint**

Run: `vendor/bin/pint --dirty --format agent && php artisan test --compact tests/Feature`

---

### Task 16: Seeder demo

**Files:**
- Modify: `database/seeders/DatabaseSeeder.php`
- Test: `tests/Feature/SeedingTest.php` (baru)

**Interfaces:**
- Produces: 2 station, 4 charger (AC slow, AC medium, DC fast, DC ultra), kendaraan demo untuk user `test@example.com`, saldo 25 kWh.

- [ ] **Step 1: Write the failing test**

```php
test('the demo seeder produces a ready to use dataset', function () {
    $this->seed();

    $driver = \App\Models\User::query()->where('email', 'test@example.com')->firstOrFail();

    expect(\App\Models\Station::query()->count())->toBe(2)
        ->and(\App\Models\Charger::query()->count())->toBe(4)
        ->and($driver->vehicles()->count())->toBe(2)
        ->and(\App\Models\TokenPack::query()->count())->toBe(5)
        ->and((float) $driver->wallet->balance_kwh)->toBe(25.0);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="demo seeder"`
Expected: FAIL — jumlah station/charger/kendaraan belum sesuai.

- [ ] **Step 3: Implement**

Perluas `DatabaseSeeder::run()`: tambah station kedua (`Alfamart Rest Area Km 19`, Bandung) dengan charger `AC-02` (acSlow 3,3 kW) dan `DC-02` (dcUltraFast, 150 kW, tariff dcUltraFast). Tambah charger `AC-01` acMedium (22 kW) pada station pertama. Buat dua kendaraan untuk `$driver` memakai `Vehicle::factory()`: satu mobil (Ioniq 5, 72,6 kWh, ccs2, primary) dan satu motor (`motorcycle()` state). Pastikan `TariffSeeder` & `TokenPackSeeder` tetap dipanggil lebih dulu.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter="demo seeder"`
Expected: PASS.

- [ ] **Step 5: Refresh database lokal**

Run: `php artisan migrate:fresh --seed --no-interaction`
Expected: selesai tanpa error; baris "Demo accounts: ..." tercetak.

- [ ] **Step 6: Checkpoint**

Run: `vendor/bin/pint --dirty --format agent && php artisan test --compact`

---

### Task 17: Verifikasi akhir

**Files:** tidak ada file baru.

- [ ] **Step 1: Jalankan seluruh suite**

Run: `php artisan test --compact`
Expected: PASS semua (test lama + baru).

- [ ] **Step 2: Jalankan formatter & static analysis**

Run: `vendor/bin/pint --format agent && vendor/bin/phpstan analyse --no-progress`
Expected: pint tanpa perubahan tersisa; phpstan tanpa error baru.

- [ ] **Step 3: Build aset frontend**

Run: `npm run build`
Expected: build sukses, tidak ada error Vite.

- [ ] **Step 4: Smoke test manual**

Run: `php artisan serve` lalu buka `/register`, daftar akun baru, tambah kendaraan di `/garage`, mulai sesi di `/stations` dengan kecepatan 60x, amati dashboard `/charge/{id}` bergerak tiap detik, tekan "Hentikan Pengisian", periksa struk, lakukan top up di `/wallet`, dan buka `/operator` sebagai `owner@evpower.test` (password `password`).

---

## Catatan implementasi

- `ChargingSession::applyBilling()` saat ini hanya mengisi atribut tanpa `save()`; komponen pemanggil wajib memanggil `save()`. Jangan ubah signature-nya karena test domain yang ada bergantung padanya.
- `ChargingSessionFactory` default memakai charger DC 50 kW. Test simulator menetapkan `vehicle_id` eksplisit agar kapasitas baterai terkontrol.
- Test yang memakai waktu simulasi wajib `Carbon::setTestNow()` dan mereset dengan `Carbon::setTestNow()` di akhir test.
- Livewire 4 SFC: nama komponen mengikuti path, mis. `resources/views/pages/charging/⚡show.blade.php` → `pages::charging.show`.
