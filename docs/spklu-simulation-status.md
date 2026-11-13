# Status Sesi — Simulasi SPKLU EV Power Station

Terakhir diperbarui: 2026-11-12

Dokumen ini merangkum keputusan, progres, dan sisa pekerjaan dari sesi implementasi. Rencana lengkap ada di `docs/superpowers/plans/2026-11-12-spklu-simulation.md`, desain di `/tmp/opencode/ev-station-simulation-design.md`.

## Ringkasan

Simulasi alur SPKLU di aplikasi Laravel 13 + Livewire 4 + Flux yang sudah ada:

1. Daftar/login (Fortify), registrasi membuat wallet dan langsung terverifikasi.
2. Garasi kendaraan (tipe, baterai, konektor).
3. Pilih station/charger/kendaraan/target SoC/kecepatan simulasi.
4. Dashboard charging live (SoC, kW, kWh, suhu, durasi, biaya) dari simulator EEMBC.
5. Stop → billing → struk digital → pelunasan dari wallet.
6. Top up token kWh dengan pembayaran simulasi (QRIS/E-Wallet).
7. Riwayat sesi & transaksi, dashboard operator (owner/admin).

## Keputusan penting

| Topik | Keputusan |
|---|---|
| Platform | Web app mobile-first (Livewire 4 SFC + Flux), bukan mobile native |
| Simulasi | Deterministik dari `started_at` × `simulation_speed`; tanpa tabel telemetri |
| Time compression | Kolom `simulation_speed` (1× atau 60×), dikunci per sesi |
| Kurva DC | Konstan sampai 80% SoC, taper linear ke 20% daya di 100% |
| Kurva AC | Konstan |
| SoC awal | 20% |
| Wallet | Prabayar kWh; start wajib saldo > 0; debit saat stop |
| Saldo kurang | Sesi `Completed` + `Unpaid`, bisa dilunasi setelah top up |
| Kendaraan | Wajib dipilih; konektor harus cocok |
| Email verification | Dimatikan untuk simulasi (auto `email_verified_at`) |
| Registrasi | Pilih peran **Driver** atau **Mitra**; admin tidak bisa dipilih saat daftar |
| Operator | Owner melihat station miliknya; admin melihat semua |
| Struktur file | `app/Actions/<Domain>/`, halaman Livewire SFC di `resources/views/pages/` |

## Progres

### Selesai

- [x] Task 1 — Registrasi: peran Driver/Mitra, phone/vehicle_type, auto-verify, wallet otomatis
- [x] Task 2 — Migrasi `target_soc`, `simulation_speed`; fillable/cast/factory
- [x] Task 3 — `App\Actions\Charging\EembcSimulator` + `ChargingReadings`
- [x] Task 4 — `StartChargingSession` (validasi, snapshot tarif, lock charger, saldo > 0)
- [x] Task 5 — `StopChargingSession` (satu transaksi terkunci, idempoten)
- [x] Task 6 — `SettleChargingSession` (hanya sesi selesai, terkunci)
- [x] Task 7 — `PurchaseTokenPack`
- [x] Route 8 halaman
- [x] Halaman `/stations`, `/charge/{session}`, `/receipt/{session}`
- [x] Halaman `/wallet`, `/history`, `/garage`, `/operator`, `/dashboard`
- [x] Sidebar navigasi SPKLU
- [x] Seeder: hanya admin + data referensi (tarif & paket token)
- [x] Finalizer terjadwal `charging:finalize-stale` (setiap menit)
- [x] Verifikasi: 97 test hijau, Pint bersih, PHPStan 0 error, `npm run build` sukses

### Perbaikan setelah review independen

- [x] Sesi berjalan tidak bisa dibayar dari struk (cegah tagihan ganda)
- [x] Struk mengarahkan sesi berjalan ke dashboard live
- [x] Riwayat menautkan sesi berjalan ke dashboard, bukan struk
- [x] Mulai sesi wajib saldo > 0
- [x] Charger dikunci saat mulai (cegah dua sesi bersamaan)
- [x] Stop & settle idempoten dengan lock baris sesi
- [x] Debit wallet berada dalam transaksi yang sama dengan penyelesaian sesi
- [x] Status charger `Offline`/`Maintenance` tidak ditimpa saat stop
- [x] Sesi terbengkalai difinalisasi oleh scheduler

## Peta file

### Domain / aksi

```
app/Actions/Charging/
  ChargingReadings.php        # value object bacaan EEMBC
  EembcSimulator.php          # SoC, daya, energi, suhu
  StartChargingSession.php    # validasi + buat sesi + reservasi charger
  StopChargingSession.php     # billing final + debit wallet (satu transaksi)
  SettleChargingSession.php   # bayar sesi Unpaid
app/Actions/Wallet/
  PurchaseTokenPack.php       # top up simulasi
app/Console/Commands/
  FinalizeStaleChargingSessions.php
```

### Halaman (Livewire 4 SFC)

```
resources/views/pages/
  ⚡dashboard.blade.php
  stations/⚡index.blade.php
  charging/⚡show.blade.php
  charging/⚡receipt.blade.php
  wallet/⚡index.blade.php
  history/⚡index.blade.php
  garage/⚡index.blade.php
  operator/⚡index.blade.php
```

### Route (`routes/web.php`)

```
GET  /dashboard              dashboard
GET  /stations               stations.index
GET  /charge/{session}       charging.show
GET  /receipt/{session}      charging.receipt
GET  /wallet                 wallet.index
GET  /history                history.index
GET  /garage                 garage.index
GET  /operator               operator.index
```

### Test

```
tests/Feature/Auth/RegistrationTest.php
tests/Feature/Charging/SimulatorTest.php
tests/Feature/Charging/StartChargingSessionTest.php
tests/Feature/Charging/StopChargingSessionTest.php
tests/Feature/Charging/SettleChargingSessionTest.php
tests/Feature/Charging/FinalizeStaleSessionsTest.php
tests/Feature/Wallet/PurchaseTokenPackTest.php
tests/Feature/Pages/PagesAccessTest.php
tests/Feature/SeedingTest.php
```

## Perintah harian

```bash
php artisan test --compact
vendor/bin/pest tests/Feature/Charging
vendor/bin/pint --format agent
vendor/bin/phpstan analyse --no-progress --memory-limit=1G
npm run build
php artisan migrate:fresh --seed
php artisan serve
php artisan schedule:work   # menjalankan finalizer sesi terbengkalai
php artisan wallet:reconcile          # cek saldo vs ledger
php artisan wallet:reconcile --fix    # koreksi saldo dari ledger
```

## Akun demo (setelah `migrate:fresh --seed`)

| Peran | Email | Password |
|---|---|---|
| Admin | admin@evpower.test | password |

Seeder hanya membuat admin dan data referensi (4 tarif, 5 paket token). Owner dan driver dibuat lewat halaman registrasi (pilih **Mitra** atau **Driver**). SPKLU dan charger belum punya CRUD di aplikasi, jadi untuk sementara dibuat lewat database/tinker.

## Catatan teknis

- `ChargingSession::applyBilling()` hanya mengisi atribut; pemanggil wajib `save()`.
- `flux:button size="lg"` dan `flux:badge size="lg"` tidak valid di Flux 2.21 (hanya `base/sm/xs`).
- Livewire 4 SFC tidak boleh punya `render()` yang mengembalikan view-nya sendiri (rekursi).
- Layout default Livewire adalah `layouts::app` (sidebar).
- Repo belum berupa git repository; checkpoint dilakukan lewat test, bukan commit.
- Test waktu simulasi memakai `Carbon::setTestNow()` dan wajib direset.
- `wire:poll.1s` hanya ada di halaman charging.

### Pass de-vibe-code (N+1 & kebersihan)

- [x] Operator: eager load `chargers.tariff`; hitungan charger dari koleksi yang sudah dimuat
- [x] Operator: alert offline dari koleksi yang sudah dimuat; KPI pendapatan hanya sesi `Paid`
- [x] Riwayat: paginator jadi `#[Computed]` (tidak query dua kali); badge status sesi
- [x] Dompet: query dipindah dari Blade ke computed; tombol bayar terkunci saat proses
- [x] Dashboard: hitungan dipindah ke computed; sesi aktif eager load
- [x] Charging live: tidak menulis DB tiap detik; biaya & token dihitung dari readings
- [x] Simulator: memakai relasi `vehicle` yang sudah dimuat; guard charger null
- [x] `Model::preventLazyLoading(! app()->isProduction())` untuk menangkap N+1
- [x] Registrasi transaksional; `expires_at` top up tidak lagi diisi `now()`
- [x] Label struk menyesuaikan status bayar
- [x] Tombol mulai/stop/bayar terkunci saat aksi berjalan

### Pass perbaikan review kedua

- [x] Halaman stasiun: saldo wallet jadi `#[Computed]`, bukan query di Blade
- [x] Auto-stop saldo memakai margin 2 poll agar bill final tidak melebihi saldo
- [x] Top up idempoten di level aksi (idempotency key + cache lock), bukan hanya tombol
- [x] Reference transaksi memakai ULID (menghapus race `count()+1`)
- [x] Aksi mulai menolak charger di SPKLU nonaktif
- [x] Simulator memakai snapshot tarif sesi, bukan tarif charger saat ini
- [x] Finalizer ikut menghentikan sesi yang saldonya tidak cukup
- [x] Struk eager load relasi + menangani `ValidationException` saat bayar ganda
- [x] Operator: hitungan unpaid memakai KPI (tidak query ulang), enum menggantikan string
- [x] Garasi: hapus/utamakan kendaraan dalam transaksi
- [x] Riwayat: return type paginator eksplisit
- [x] Unique index `wallet_transactions (wallet_id, reference)` — cegah ledger ganda
- [x] Command `wallet:reconcile` (opsi `--fix`) + test rekonsiliasi saldo vs ledger

## Minor yang ditunda (dari review)

1. Riwayat belum menampilkan daftar top up (status sesi sudah ada).
2. Kartu dashboard belum menjadi tautan ke dompet/garasi.
3. Seeder menempatkan AC-02 di station pertama (bukan station kedua seperti rencana).
4. `ChargingSession` fillable masih luas (`user_id`, `started_at`).
5. `running()` mencakup `Pending`.
6. `Model::preventLazyLoading` tidak menangkap lazy load pada route binding satu model (perilaku framework); gunakan `shouldBeStrict()` bila ingin lebih ketat.

## Sisa risiko

1. `wire:poll.1s` membebani server saat demo; hanya aktif di satu halaman.
2. Belum ada policy terpusat; otorisasi dicek di komponen (`abort_unless`).
3. Time compression dikunci saat mulai; mengubah di tengah sesi tidak didukung.
4. Belum ada gateway pembayaran nyata, OCPP, atau notifikasi.
5. Auto-verify email dan top up simulasi harus digerbangi flag demo sebelum produksi.
