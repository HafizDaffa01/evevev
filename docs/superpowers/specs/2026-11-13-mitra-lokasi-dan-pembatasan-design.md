# Desain: Lokasi Mitra Saat Registrasi & Pembatasan Fitur Konsumen

Tanggal: 2026-11-13

## Tujuan

1. Akun **mitra** (role `owner`) menentukan lokasi SPKLU-nya saat registrasi, dan lokasi itu **hanya diisi sekali** (tidak ada UI untuk mengubahnya setelah akun dibuat).
2. Akun mitra **dan admin** **tidak bisa** memakai fitur konsumen: top up token kWh, menambah kendaraan, memulai pengisian, dan riwayat pengisian.

## Non-tujuan

- CRUD station/charger penuh untuk mitra.
- Peta/koordinat (latitude/longitude) saat registrasi.
- Mengubah alur registrasi driver.
- Menghapus wallet mitra yang sudah terlanjur dibuat.

## Pendekatan

Satu pendekatan yang masuk akal: **lokasi menjadi bagian dari langkah 2 wizard registrasi**, lalu `CreateNewUser` membuat `Station` dalam transaksi yang sama dengan pembuatan user. Alternatif lain ditolak:

- **Halaman onboarding terpisah setelah daftar** — menambah langkah dan state "belum punya lokasi" yang harus ditangani di banyak tempat.
- **Menyimpan lokasi di tabel `users`** — menduplikasi data yang sudah dimiliki `stations` dan membuat dashboard operator tetap kosong.

Pembatasan dilakukan **di server** (bukan hanya menyembunyikan menu), mengikuti pola `abort_unless` yang sudah dipakai halaman Operator.

## Detail

### Registrasi mitra

Saat role `owner` dipilih di langkah 2, tampilkan fieldset **Lokasi SPKLU**:

| Field | Aturan |
|---|---|
| `station_name` | wajib jika owner, string, max 255 |
| `station_brand` | wajib jika owner, string, max 255 |
| `station_address` | wajib jika owner, string, max 255 |
| `station_city` | wajib jika owner, string, max 255 |
| `station_province` | opsional, string, max 255 |
| `station_postal_code` | opsional, string, max 10 |
| `station_operating_hours` | opsional, string, max 255, default `24 Jam` |

- Validasi kondisional memakai `Rule::requiredIf($isOwner)`.
- `CreateNewUser` membuat `Station` dengan `owner_id`, `status = Active`, dan field di atas di dalam `DB::transaction` yang sama.
- Registrasi driver tidak membuat station dan tidak mewajibkan field lokasi.
- Wizard JS: fieldset muncul/hilang saat role berubah; tombol "Lanjut" di langkah 2 memvalidasi field lokasi jika owner; error validasi lokasi mengembalikan wizard ke langkah 2.
- Tidak ada form edit lokasi di halaman profil maupun operator. Lokasi hanya ditampilkan (read-only) di dashboard operator.

### Pembatasan mitra

- Middleware `driver` (`EnsureUserIsDriver`) menjaga **semua** route konsumen: Dompet, Garasi, Isi Daya, Riwayat, `/dashboard`, dan halaman charging. Non-driver (owner **dan admin**) di-**redirect** ke `/operator`.
- Guard 403 tetap ada di aksi mutasi (`purchase()` di Dompet, `add()` di Garasi) sebagai jaring pengaman karena endpoint Livewire tidak melewati middleware route.
- Sidebar: item Dompet, Garasi, Isi Daya, Riwayat hanya untuk driver. Owner **dan admin** melihat **Operator** (dan tetap bisa membuka Pengaturan).
- **Admin ikut terkunci** sebagai operator-only, sesuai keputusan pengguna 2026-11-13 dan `OPENCODE-NOTE.md`.

## File yang disentuh

- `app/Models/User.php`
- `app/Http/Middleware/EnsureUserIsDriver.php`
- `bootstrap/app.php`
- `routes/web.php`
- `app/Actions/Fortify/CreateNewUser.php`
- `resources/views/pages/auth/register.blade.php`
- `resources/views/pages/wallet/⚡index.blade.php`
- `resources/views/pages/garage/⚡index.blade.php`
- `resources/views/pages/stations/⚡index.blade.php`
- `resources/views/pages/history/⚡index.blade.php`
- `resources/views/pages/⚡dashboard.blade.php`
- `resources/views/layouts/app/sidebar.blade.php`
- Test: `tests/Feature/Auth/RegistrationTest.php`, `tests/Feature/Pages/PagesAccessTest.php`

## Verifikasi

- Registrasi owner tanpa lokasi → error validasi, user tidak dibuat.
- Registrasi owner dengan lokasi → user + station dibuat, `owner_id` benar.
- Registrasi driver → tidak ada station.
- Owner **dan admin** membuka Dompet/Garasi/Isi Daya/Riwayat/dashboard → redirect ke `/operator`.
- Aksi `purchase()` dan `add()` dipanggil langsung oleh non-driver → 403.
- Sidebar owner **dan admin** tidak memuat tautan fitur konsumen.
- Test yang sudah ada tetap hijau; Pint dan PHPStan bersih.
