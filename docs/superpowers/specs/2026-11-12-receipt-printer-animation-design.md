# Animasi Struk Printer Mini — Design

Tanggal: 2026-11-12
Status: menunggu persetujuan

## Tujuan

Menampilkan animasi struk keluar dari printer mini di tengah layar sebagai bukti
pembayaran pada dua momen:

1. Setelah top up token kWh berhasil di `/wallet`.
2. Saat sesi charging dimulai di `/charge/{session}`.

Animasi ini murni visual. Logika uang tidak berubah: token charging tetap
dipotong saat sesi berhenti (`StopChargingSession`), bukan saat mulai.

## Keputusan

| Topik | Keputusan |
|---|---|
| Visual | Printer mini di tengah layar, backdrop tipis, kertas struk slide keluar dari slot, baris teks muncul berurutan, tombol tutup |
| Teknologi | Blade component + Alpine.js + CSS keyframes; tanpa dependency baru |
| Trigger top up | `purchase()` sukses → dispatch event `receipt-printed` |
| Trigger charging | `start()` sukses → flash payload → redirect → `charging.show` mount → dispatch event |
| Data | Diambil dari model yang sudah ada (`Topup`, `ChargingSession`, `Wallet`) |
| Status struk | `LUNAS` (visual), footer `Simulasi SPKLU` |
| Feedback | Toast sukses untuk dua aksi diganti animasi; toast error tetap |
| Aksesibilitas | `role="dialog"`, `aria-modal`, tutup via tombol/overlay/Escape, hormati `prefers-reduced-motion` |

## Non-goals

- Tidak mengubah alur billing atau timing debit wallet.
- Tidak ada print/download PDF atau `window.print`.
- Tidak ada suara printer.
- Tidak ada halaman riwayat struk baru.

## Komponen

`resources/views/components/receipt-printer.blade.php`

- Dipasang sekali di `resources/views/layouts/app/sidebar.blade.php` agar global.
- Mendengarkan event `window` `receipt-printed`.
- Payload: `title`, `reference`, `lines[]` (`label`, `value`), `total`, `status`,
  `footer`.
- State Alpine: `open`, `receipt`; tutup dengan tombol, klik backdrop, atau Escape.
- Animasi: kertas `clip-path` dari atas ke bawah, baris teks fade-in bertahap,
  LED printer berdenyut. `prefers-reduced-motion` mematikan animasi.

## Trigger

### Top up (`resources/views/pages/wallet/⚡index.blade.php`)

Setelah `PurchaseTokenPack` mengembalikan `Topup`, dispatch:

```
title: STRUK TOP UP
reference: TOPUP-XXXXXXXX
lines: Paket, Token, Harga, Metode, Saldo token
total: Rp ...
status: LUNAS
```

### Charging (`resources/views/pages/stations/⚡index.blade.php` + `charging/⚡show.blade.php`)

Setelah `StartChargingSession` sukses, susun payload dari sesi:

```
title: STRUK PENGISIAN
reference: TRX-...
lines: SPKLU, Charger, Kendaraan, Target SoC, Estimasi energi,
       Tarif, Service fee, Estimasi biaya, Token, Saldo token
total: Rp ...
status: LUNAS
```

Flash payload, redirect ke `charging.show`, lalu dispatch di `mount()`.

## Catatan penting

Karena debit charging masih terjadi saat stop, struk di awal sesi adalah bukti
visual, bukan cermin saldo akhir. Saldo yang ditampilkan adalah saldo saat struk
dicetak (sebelum debit). Jika ingin struk yang benar-benar mencerminkan debit,
animasi harus dipindah ke momen stop/pelunasan.

## Test

- Animasi adalah UI murni; tidak ada test CSS.
- Tambah assertion ringan bahwa event `receipt-printed` ter-dispatch setelah top
  up, dan flash `receipt` terisi setelah mulai charging.
- Jalankan test yang ada dan `npm run build`.
