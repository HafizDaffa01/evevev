<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}</title>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        <meta name="description" content="EV Power Station menghadirkan SPKLU cepat, aman, dan transparan di jaringan minimarket Indonesia. Peluang investasi SPKLU dengan lahan parkir minimarket dan pengalaman charging modern.">
        <meta property="og:title" content="EV Power Station — SPKLU Minimarket Indonesia 2026">
        <meta property="og:description" content="Pom bensin listrik masa depan di minimarket. Investasi SPKLU, metering presisi EEMBC, dan pengalaman charging modern.">
        <meta property="og:type" content="website">

        @if (! Vite::isRunningHot() && is_file(public_path('build/manifest.json')))
            <style>{!! Vite::content('resources/css/landing.css') !!}</style>
        @else
            @vite(['resources/css/landing.css'])
        @endif

        <link rel="preload" href="/fonts/outfit-800.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="/fonts/work-sans-400.woff2" as="font" type="font/woff2" crossorigin>

        <style>
            .landing-grid {
                background-image: radial-gradient(circle at 1px 1px, rgb(15 23 42 / 0.07) 1px, transparent 0);
                background-size: 28px 28px;
            }

            a:focus-visible,
            button:focus-visible,
            summary:focus-visible,
            input:focus-visible {
                outline: 2px solid #059669;
                outline-offset: 2px;
            }
        </style>
    </head>
    <body class="font-body bg-white text-slate-900 antialiased selection:bg-emerald-200 selection:text-emerald-950">
        <a
            href="#main"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-full focus:bg-slate-950 focus:px-5 focus:py-3 focus:text-sm focus:font-semibold focus:text-white"
        >
            Lewati ke konten
        </a>

        <header class="sticky top-0 z-50 border-b border-slate-200/70 bg-white/85 backdrop-blur-xl">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5" aria-label="EV Power Station — beranda">
                    <span class="grid size-9 place-items-center rounded-xl bg-gradient-to-br from-emerald-500 to-cyan-600 text-white shadow-lg shadow-emerald-600/20">
                        <flux:icon name="bolt" variant="solid" class="size-5" />
                    </span>
                    <span class="flex flex-col leading-none">
                        <span class="font-display text-base font-bold tracking-tight text-slate-900">EV POWER STATION</span>
                        <span class="mt-1 text-[10px] font-medium uppercase tracking-[0.18em] text-slate-500">SPKLU Minimarket · 2026</span>
                    </span>
                </a>

                <nav class="hidden items-center gap-1 lg:flex" aria-label="Navigasi utama">
                    <a href="#cari-spklu" class="rounded-full px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Cari SPKLU</a>
                    <a href="#mitra" class="rounded-full px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Untuk Mitra</a>
                    <a href="#teknologi" class="rounded-full px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Teknologi</a>
                    <a href="#investasi" class="rounded-full px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Investasi</a>
                    <a href="#faq" class="rounded-full px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">FAQ</a>
                </nav>

                <div class="hidden items-center gap-2 sm:flex">
                    <a href="{{ route('login') }}" class="rounded-full px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="inline-flex items-center gap-2 rounded-full bg-slate-950 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-950 focus-visible:ring-offset-2">
                        Jadi Mitra
                        <flux:icon name="arrow-right" class="size-4" />
                    </a>
                </div>

                <div class="relative flex items-center gap-2 sm:hidden" data-mobile-menu>
                    <a href="{{ route('register') }}" class="rounded-full bg-slate-950 px-4 py-2 text-xs font-semibold text-white">Jadi Mitra</a>
                    <button
                        type="button"
                        class="grid size-10 place-items-center rounded-full border border-slate-200 text-slate-700 transition hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-400"
                        data-menu-toggle
                        aria-expanded="false"
                        aria-controls="mobile-menu"
                        aria-label="Buka menu navigasi"
                    >
                        <flux:icon name="bars-3" class="size-5" data-menu-icon-open />
                        <flux:icon name="x-mark" class="hidden size-5" data-menu-icon-close />
                    </button>

                    <div
                        id="mobile-menu"
                        data-menu-panel
                        class="absolute right-0 top-full mt-3 hidden w-56 overflow-hidden rounded-2xl border border-slate-200 bg-white p-2 shadow-xl shadow-slate-900/10"
                    >
                        <a href="#cari-spklu" class="block rounded-xl px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Cari SPKLU</a>
                        <a href="#mitra" class="block rounded-xl px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Untuk Mitra</a>
                        <a href="#teknologi" class="block rounded-xl px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Teknologi</a>
                        <a href="#investasi" class="block rounded-xl px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Investasi</a>
                        <a href="#faq" class="block rounded-xl px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">FAQ</a>
                        <div class="my-2 h-px bg-slate-100"></div>
                        <a href="{{ route('login') }}" class="block rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-900 hover:bg-slate-100">Masuk</a>
                    </div>
                </div>
            </div>
        </header>

        <main id="main">
            {{-- Hero --}}
            <section class="relative overflow-hidden">
                <div class="landing-grid absolute inset-0 opacity-70"></div>
                <div class="absolute -right-40 -top-40 size-[36rem] rounded-full bg-emerald-200/40 blur-3xl"></div>
                <div class="absolute -left-40 top-40 size-[30rem] rounded-full bg-cyan-200/40 blur-3xl"></div>

                <div class="relative mx-auto grid max-w-7xl items-center gap-14 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-[1.05fr_0.95fr] lg:px-8 lg:py-28">
                    <div>
                        <span class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                            <span class="relative flex size-2" aria-hidden="true">
                                <span class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-75 motion-reduce:animate-none"></span>
                                <span class="relative inline-flex size-2 rounded-full bg-emerald-500"></span>
                            </span>
                            Untuk pengguna EV & pemilik minimarket
                        </span>

                        <h1 class="mt-6 font-display text-4xl font-extrabold leading-[1.05] tracking-tight text-slate-950 sm:text-5xl lg:text-6xl">
                            Charge di minimarket terdekat,
                            <span class="bg-gradient-to-r from-emerald-600 to-cyan-600 bg-clip-text text-transparent">atau jadikan minimarket Anda SPKLU.</span>
                        </h1>

                        <p class="mt-6 max-w-xl text-base leading-relaxed text-slate-600 sm:text-lg">
                            Untuk pengguna EV: temukan SPKLU terdekat dan isi daya sambil belanja. Untuk pemilik minimarket: manfaatkan lahan parkir dan 40.000+ potensi lokasi jadi pendapatan baru.
                        </p>

                        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                            <a href="#cari-spklu" class="group inline-flex items-center justify-center gap-2 rounded-full bg-emerald-600 px-6 py-3.5 text-sm font-semibold text-white shadow-lg shadow-emerald-600/25 transition hover:bg-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                                Cari SPKLU Terdekat
                                <flux:icon name="arrow-right" class="size-4 transition group-hover:translate-x-0.5" />
                            </a>
                            <a href="#mitra" class="inline-flex items-center justify-center gap-2 rounded-full border border-slate-300 bg-white px-6 py-3.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2">
                                Jadi Mitra Minimarket
                            </a>
                        </div>

                        <dl class="mt-10 grid max-w-lg grid-cols-2 gap-4 border-t border-slate-200 pt-6 sm:grid-cols-4">
                            <div>
                                <dt class="text-xs text-slate-500">Kendaraan listrik</dt>
                                <dd class="mt-1 font-display text-lg font-bold text-slate-900">333.561</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-500">Outlet minimarket</dt>
                                <dd class="mt-1 font-display text-lg font-bold text-slate-900">40.000+</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-500">Dwell time</dt>
                                <dd class="mt-1 font-display text-lg font-bold text-slate-900">15–30 mnt</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-500">Payback</dt>
                                <dd class="mt-1 font-display text-lg font-bold text-slate-900">2,5 thn</dd>
                            </div>
                        </dl>
                        <p class="mt-3 text-[11px] text-slate-400">Data kendaraan: SRUT 2025. Payback: proyeksi Paket B.</p>
                    </div>

                    {{-- EEMBC live dashboard mockup --}}
                    <div class="relative mx-auto w-full max-w-md lg:max-w-none">
                        <div class="absolute -inset-6 rounded-[2.5rem] bg-gradient-to-tr from-emerald-200/60 via-cyan-100/50 to-transparent blur-2xl"></div>

                        <div class="relative rounded-[2rem] border border-slate-200 bg-white p-5 shadow-2xl shadow-emerald-900/10 sm:p-6">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <span class="grid size-11 place-items-center rounded-2xl bg-emerald-600 text-white">
                                        <flux:icon name="bolt" variant="solid" class="size-6" />
                                    </span>
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900">DC-01 Fast · 50 kW</p>
                                        <p class="text-xs text-slate-500">Indomaret Point · Yogyakarta</p>
                                    </div>
                                </div>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700">
                                    <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                    EEMBC ACTIVE
                                </span>
                            </div>

                            <div class="mt-6 flex items-center justify-center">
                                <div class="relative flex size-40 items-center justify-center rounded-full" style="background: conic-gradient(#10b981 0 45%, #e2e8f0 45% 100%);">
                                    <div class="flex size-32 flex-col items-center justify-center rounded-full bg-white">
                                        <span class="font-display text-3xl font-extrabold text-slate-950">45%</span>
                                        <span class="text-[11px] text-slate-500">State of Charge</span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-6 grid grid-cols-2 gap-3">
                                <div class="rounded-2xl bg-slate-50 p-3">
                                    <p class="text-[11px] text-slate-500">Daya masuk</p>
                                    <p class="mt-0.5 font-display text-lg font-bold text-slate-900">48,2 kW</p>
                                </div>
                                <div class="rounded-2xl bg-slate-50 p-3">
                                    <p class="text-[11px] text-slate-500">Energi tersalur</p>
                                    <p class="mt-0.5 font-display text-lg font-bold text-slate-900">14,5 kWh</p>
                                </div>
                                <div class="rounded-2xl bg-slate-50 p-3">
                                    <p class="text-[11px] text-slate-500">Suhu charger</p>
                                    <p class="mt-0.5 font-display text-lg font-bold text-slate-900">36°C</p>
                                </div>
                                <div class="rounded-2xl bg-slate-50 p-3">
                                    <p class="text-[11px] text-slate-500">Durasi sesi</p>
                                    <p class="mt-0.5 font-display text-lg font-bold text-slate-900">00:12:30</p>
                                </div>
                            </div>

                            <div class="mt-3 rounded-2xl bg-slate-950 p-4 text-white">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-white/60">Live billing</span>
                                    <span class="font-semibold text-emerald-400">EEMBC</span>
                                </div>
                                <p class="mt-1 font-display text-xl font-bold">Rp 42.500</p>
                                <div class="mt-1 flex items-center justify-between text-[11px] text-white/60">
                                    <span>14,5 kWh · Rp 2.467/kWh</span>
                                    <span>+ service fee</span>
                                </div>
                                <div class="mt-3 rounded-xl bg-red-500 py-2 text-center text-xs font-semibold text-white">Hentikan Pengisian</div>
                            </div>
                        </div>

                        <div class="absolute -bottom-5 -left-3 hidden items-center gap-2.5 rounded-2xl border border-slate-200 bg-white p-3 shadow-xl shadow-slate-900/10 sm:flex">
                            <span class="grid size-9 place-items-center rounded-xl bg-emerald-50 text-emerald-600">
                                <flux:icon name="shield-check" class="size-5" />
                            </span>
                            <div>
                                <p class="text-xs font-semibold text-slate-900">Audit log aman</p>
                                <p class="text-[11px] text-slate-500">Immutable anti-fraud</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Station finder --}}
            <section id="cari-spklu" class="scroll-mt-24 border-y border-slate-200 bg-slate-50">
                <div class="mx-auto max-w-7xl px-4 py-20 sm:px-6 sm:py-28 lg:px-8">
                    <div class="grid gap-10 lg:grid-cols-[0.9fr_1.1fr] lg:items-start">
                        <div>
                            <p class="text-sm font-semibold uppercase tracking-[0.2em] text-emerald-700">Untuk pengguna EV</p>
                            <h2 class="mt-3 font-display text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Pergi charge ke SPKLU terdekat.</h2>
                            <p class="mt-4 text-slate-600">Cari stasiun berdasarkan nama atau kota, atau gunakan lokasi Anda untuk mengurutkan dari yang paling dekat.</p>

                            <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                                <button type="button" data-locate class="inline-flex items-center justify-center gap-2 rounded-full bg-emerald-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-emerald-600/25 transition hover:bg-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                                    <flux:icon name="map-pin" class="size-4" />
                                    Gunakan lokasi saya
                                </button>
                                <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-2 rounded-full border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">
                                    Buka aplikasi
                                </a>
                            </div>
                            <p data-locate-status class="mt-3 text-sm text-slate-500" role="status" aria-live="polite"></p>

                            <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4">
                                <label for="station-search" class="text-sm font-medium text-slate-700">Cari stasiun</label>
                                <div class="mt-2 flex items-center gap-2 rounded-xl border border-slate-200 px-3 focus-within:border-emerald-500 focus-within:ring-2 focus-within:ring-emerald-500/20">
                                    <flux:icon name="magnifying-glass" class="size-5 text-slate-400" />
                                    <input id="station-search" type="search" data-station-search placeholder="Nama stasiun atau kota..." class="w-full border-0 bg-transparent py-2.5 text-sm text-slate-900 outline-none placeholder:text-slate-400 focus:ring-0">
                                </div>
                            </div>
                        </div>

                        <div>
                            <div data-station-list class="space-y-3">
                                @forelse ($stations as $station)
                                    <article
                                        data-station-card
                                        data-lat="{{ $station['latitude'] }}"
                                        data-lng="{{ $station['longitude'] }}"
                                        data-search="{{ strtolower($station['name'].' '.$station['city'].' '.$station['address']) }}"
                                        class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
                                    >
                                        <div class="flex items-start justify-between gap-3">
                                            <div>
                                                <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">{{ $station['brand'] }}</p>
                                                <h3 class="mt-1 font-display text-lg font-bold text-slate-950">{{ $station['name'] }}</h3>
                                                <p class="mt-1 text-sm text-slate-600">{{ $station['address'] }}, {{ $station['city'] }}</p>
                                            </div>
                                            <span class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700">{{ $station['available_chargers'] }}/{{ $station['chargers'] }} tersedia</span>
                                        </div>

                                        <div class="mt-4 flex flex-wrap items-center gap-3 text-xs text-slate-500">
                                            <span class="inline-flex items-center gap-1.5">
                                                <flux:icon name="clock" class="size-4" />
                                                {{ $station['operating_hours'] }}
                                            </span>
                                            <span class="inline-flex items-center gap-1.5">
                                                <flux:icon name="bolt" class="size-4" />
                                                {{ $station['chargers'] }} charger
                                            </span>
                                            <span data-distance class="hidden font-semibold text-emerald-700"></span>
                                        </div>

                                        <div class="mt-4 flex flex-wrap gap-2">
                                            @if ($station['latitude'] && $station['longitude'])
                                                <a href="https://www.google.com/maps/dir/?api=1&amp;destination={{ $station['latitude'] }},{{ $station['longitude'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 rounded-full bg-slate-950 px-4 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
                                                    <flux:icon name="map-pin" class="size-4" />
                                                    Rute ke sini
                                                </a>
                                            @endif
                                            <a href="{{ route('register') }}" class="inline-flex items-center gap-1.5 rounded-full border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">
                                                Mulai charging
                                            </a>
                                        </div>
                                    </article>
                                @empty
                                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center">
                                        <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-slate-100 text-slate-500">
                                            <flux:icon name="map-pin" class="size-6" />
                                        </span>
                                        <p class="mt-4 font-display text-lg font-bold text-slate-900">Belum ada stasiun aktif</p>
                                        <p class="mt-2 text-sm text-slate-600">Jaringan SPKLU sedang disiapkan. Daftar untuk mendapat notifikasi stasiun terdekat.</p>
                                        <a href="{{ route('register') }}" class="mt-4 inline-flex items-center gap-2 rounded-full bg-slate-950 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">Daftar sekarang</a>
                                    </div>
                                @endforelse
                            </div>
                            <p data-station-empty class="mt-4 hidden text-center text-sm text-slate-500">Tidak ada stasiun yang cocok. Coba kata kunci lain.</p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Three pillars --}}
            <section class="border-b border-slate-200 bg-slate-50/70">
                <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
                    <div class="mx-auto max-w-2xl text-center">
                        <p class="text-sm font-semibold uppercase tracking-[0.2em] text-emerald-700">Tiga pilar layanan</p>
                        <h2 class="mt-3 font-display text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Bukan sekadar charger. Ini SPBU listrik.</h2>
                    </div>

                    <div class="mt-10 grid gap-4 md:grid-cols-3">
                        @foreach ([
                            ['bolt', 'Pengalaman SPBU modern', 'Alur satu arah: datang, plug-in, charge, bayar, pergi. Cepat dan setara SPBU konvensional.'],
                            ['chart-bar', 'Billing & digital presisi', 'EEMBC mengukur kWh secara presisi dan menghitung tarif PLN + service fee otomatis.'],
                            ['building-storefront', 'Komersial & hub sosial', 'Lounge, minimarket, kafe, Wi-Fi, dan toilet membuat waktu tunggu produktif.'],
                        ] as [$icon, $title, $description])
                            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                                <div class="flex size-11 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                                    <flux:icon :name="$icon" class="size-6" />
                                </div>
                                <h3 class="mt-4 font-display text-lg font-bold text-slate-950">{{ $title }}</h3>
                                <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $description }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Two audiences --}}
            <section id="mitra" class="mx-auto max-w-7xl scroll-mt-24 px-4 py-20 sm:px-6 sm:py-28 lg:px-8">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="text-sm font-semibold uppercase tracking-[0.2em] text-emerald-700">Dua peran, satu ekosistem</p>
                    <h2 class="mt-3 font-display text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Punya lahan atau kendaraan listrik?</h2>
                    <p class="mt-4 text-slate-600">Keduanya terhubung dalam satu jaringan SPKLU yang dirancang untuk lalu lintas harian minimarket.</p>
                </div>

                <div class="mt-12 grid gap-6 lg:grid-cols-2">
                    <article class="relative overflow-hidden rounded-3xl bg-slate-950 p-8 text-white shadow-2xl shadow-slate-900/20 sm:p-10">
                        <div class="absolute -right-16 -top-16 size-64 rounded-full bg-emerald-500/20 blur-3xl"></div>
                        <div class="relative">
                            <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-emerald-300">
                                <flux:icon name="building-storefront" class="size-4" />
                                Untuk mitra & investor
                            </span>
                            <h3 class="mt-5 font-display text-2xl font-bold sm:text-3xl">Lahan parkir Anda, SPKLU kami, bagi hasil bersama.</h3>
                            <p class="mt-3 text-sm leading-relaxed text-slate-300">Minimarket menyediakan lahan dan akses listrik dasar. Investor menyediakan CapEx. Kami mengelola instalasi, operasional, dan billing.</p>

                            <ul class="mt-6 space-y-3 text-sm text-slate-200">
                                @foreach ([
                                    'Skema bagi hasil 70% investor / 30% pengelola minimarket.',
                                    'Payback period 2,5 tahun pada proyeksi Paket B.',
                                    'Dashboard operator untuk memantau charger dan transaksi.',
                                ] as $benefit)
                                    <li class="flex gap-3">
                                        <flux:icon name="check-circle" class="mt-0.5 size-5 shrink-0 text-emerald-400" />
                                        {{ $benefit }}
                                    </li>
                                @endforeach
                            </ul>

                            <a href="#investasi" class="group mt-8 inline-flex items-center gap-2 rounded-full bg-emerald-500 px-6 py-3 text-sm font-semibold text-slate-950 transition hover:bg-emerald-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950">
                                Lihat Paket Investasi
                                <flux:icon name="arrow-right" class="size-4 transition group-hover:translate-x-0.5" />
                            </a>
                        </div>
                    </article>

                    <article id="untuk-pengguna" class="relative overflow-hidden rounded-3xl border border-slate-200 bg-white p-8 shadow-xl shadow-slate-900/5 sm:p-10">
                        <div class="absolute -right-16 -top-16 size-64 rounded-full bg-cyan-100/70 blur-3xl"></div>
                        <div class="relative">
                            <span class="inline-flex items-center gap-2 rounded-full bg-cyan-50 px-3 py-1 text-xs font-semibold text-cyan-700">
                                <flux:icon name="device-phone-mobile" class="size-4" />
                                Untuk pengguna EV
                            </span>
                            <h3 class="mt-5 font-display text-2xl font-bold text-slate-950 sm:text-3xl">Isi daya sambil belanja. Selesai, struk langsung masuk.</h3>
                            <p class="mt-3 text-sm leading-relaxed text-slate-600">Empat langkah sederhana: instal aplikasi, pilih lokasi, pantau pengisian real-time, lalu terima struk digital.</p>

                            <ul class="mt-6 space-y-3 text-sm text-slate-700">
                                @foreach ([
                                    'Pilih SPKLU dari minimarket terdekat di aplikasi.',
                                    'Pantau SoC, daya masuk, energi, suhu, dan durasi.',
                                    'Bayar cashless via QRIS/e-wallet, struk tersimpan permanen.',
                                ] as $benefit)
                                    <li class="flex gap-3">
                                        <flux:icon name="check-circle" class="mt-0.5 size-5 shrink-0 text-cyan-600" />
                                        {{ $benefit }}
                                    </li>
                                @endforeach
                            </ul>

                            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                                <a href="#cari-spklu" class="inline-flex items-center justify-center gap-2 rounded-full bg-slate-950 px-6 py-3 text-sm font-semibold text-white transition hover:bg-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-950 focus-visible:ring-offset-2">
                                    Cari SPKLU Terdekat
                                </a>
                                <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-2 rounded-full border border-slate-300 px-6 py-3 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2">
                                    Daftar sebagai Pengguna
                                </a>
                            </div>
                        </div>
                    </article>
                </div>
            </section>

            {{-- Zoning --}}
            <section class="border-y border-slate-200 bg-slate-50">
                <div class="mx-auto max-w-7xl px-4 py-20 sm:px-6 sm:py-28 lg:px-8">
                    <div class="max-w-2xl">
                        <p class="text-sm font-semibold uppercase tracking-[0.2em] text-emerald-700">Tata letak & zonasi</p>
                        <h2 class="mt-3 font-display text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Alur satu arah, tiga zona yang jelas.</h2>
                        <p class="mt-4 text-slate-600">Sirkulasi kendaraan dirancang turn-around agar tidak menumpuk di area parkir minimarket.</p>
                    </div>

                    <div class="mt-10 grid gap-4 md:grid-cols-3">
                        @foreach ([
                            ['A', 'Motor listrik', '10–20 bay', 'Pengisian AC aman khusus roda dua dengan manajemen kabel gantung.'],
                            ['B', 'Mobil listrik', '6–10 bay', 'Kombinasi AC Medium 22 kW dan DC Fast/Ultra Fast 50–200 kW. Parkir cepat.'],
                            ['C', 'Customer', 'Lounge & retail', 'Lounge tunggu, minimarket, kafe, Wi-Fi, toilet, dan kasir mandiri.'],
                        ] as [$zone, $title, $capacity, $description])
                            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                                <div class="flex items-center justify-between">
                                    <span class="grid size-10 place-items-center rounded-xl bg-slate-950 font-display text-sm font-bold text-white">Zona {{ $zone }}</span>
                                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">{{ $capacity }}</span>
                                </div>
                                <h3 class="mt-4 font-display text-lg font-bold text-slate-950">{{ $title }}</h3>
                                <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $description }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Charger specs --}}
            <section id="teknologi" class="mx-auto max-w-7xl scroll-mt-24 px-4 py-20 sm:px-6 sm:py-28 lg:px-8">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="text-sm font-semibold uppercase tracking-[0.2em] text-emerald-700">Spesifikasi pengisian</p>
                    <h2 class="mt-3 font-display text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Satu jaringan, empat tipe charger.</h2>
                    <p class="mt-4 text-slate-600">Dari motor listrik hingga mobil high-turnover, setiap tipe punya peran dan tarifnya sendiri.</p>
                </div>

                <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @forelse ($tariffs as $tariff)
                        <article class="relative flex flex-col rounded-3xl border p-6 {{ $tariff['popular'] ? 'border-emerald-500 bg-emerald-50/50 shadow-xl shadow-emerald-900/10' : 'border-slate-200 bg-white' }}">
                            @if ($tariff['popular'])
                                <span class="absolute -top-3 left-6 rounded-full bg-emerald-600 px-3 py-1 text-[11px] font-semibold text-white">Paling populer</span>
                            @endif

                            <div class="flex size-11 items-center justify-center rounded-2xl {{ $tariff['popular'] ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-700' }}">
                                <flux:icon :name="$tariff['icon']" class="size-6" />
                            </div>
                            <h3 class="mt-4 font-display text-lg font-bold text-slate-950">{{ $tariff['name'] }}</h3>
                            <p class="mt-1 text-sm text-slate-600">{{ $tariff['target'] }}</p>

                            <dl class="mt-4 space-y-2 text-sm">
                                <div class="flex items-center justify-between gap-2">
                                    <dt class="text-slate-500">Daya</dt>
                                    <dd class="font-semibold text-slate-900">{{ $tariff['power'] }}</dd>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <dt class="text-slate-500">Durasi</dt>
                                    <dd class="font-semibold text-slate-900">{{ $tariff['duration'] }}</dd>
                                </div>
                            </dl>

                            <div class="mt-5 flex items-baseline gap-1 border-t border-slate-200 pt-4">
                                <span class="font-display text-2xl font-extrabold text-slate-950">Rp {{ number_format($tariff['price'], 0, ',', '.') }}</span>
                                <span class="text-sm text-slate-500">/kWh</span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">+ biaya layanan Rp {{ number_format($tariff['service_fee'], 0, ',', '.') }}</p>
                        </article>
                    @empty
                        <p class="col-span-full text-center text-slate-500">Tarif sedang diperbarui.</p>
                    @endforelse
                </div>

                <p class="mt-6 text-center text-xs text-slate-500">*Tarif final mengikuti pengaturan masing-masing stasiun.</p>
            </section>

            {{-- EEMBC & safety --}}
            <section class="border-y border-slate-200 bg-slate-950 text-white">
                <div class="mx-auto grid max-w-7xl gap-12 px-4 py-20 sm:px-6 sm:py-28 lg:grid-cols-2 lg:items-start lg:px-8">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-[0.2em] text-emerald-400">Otak pengisian</p>
                        <h2 class="mt-3 font-display text-3xl font-bold tracking-tight sm:text-4xl">EEMBC: meteran presisi, billing otomatis.</h2>
                        <p class="mt-4 text-slate-300">EV Energy Meter & Billing Controller mengukur tegangan, arus, daya, energi, dan suhu — lalu menghitung tarif dasar PLN plus service fee secara otomatis.</p>

                        <div class="mt-8 space-y-4">
                            @foreach ([
                                ['signal', 'Input presisi', 'Tegangan (V), arus (A), daya (kW), energi (kWh), dan suhu charger.'],
                                ['chart-bar', 'Processing unit', 'Membuat session ID, menghitung tarif PLN + service fee, dan menyiapkan struk.'],
                                ['shield-check', 'Output & audit', 'Data ke layar charger, struk digital, dan audit log immutable di cloud.'],
                            ] as [$icon, $title, $description])
                                <div class="flex gap-4 rounded-2xl border border-white/10 bg-white/5 p-4">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-500/15 text-emerald-400">
                                        <flux:icon :name="$icon" class="size-5" />
                                    </span>
                                    <div>
                                        <h3 class="font-display text-base font-bold text-white">{{ $title }}</h3>
                                        <p class="mt-1 text-sm leading-relaxed text-slate-300">{{ $description }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div class="rounded-3xl border border-white/10 bg-white/5 p-6">
                            <h3 class="font-display text-lg font-bold text-white">Distribusi daya</h3>
                            <div class="mt-4 flex flex-wrap items-center gap-2 text-xs font-medium text-slate-300">
                                @foreach (['PLN Supply', 'Main Switchgear', 'Trafo Distribusi', 'Panel Busbar', 'EV Charger'] as $step)
                                    <span class="rounded-full border border-white/10 bg-white/5 px-3 py-1.5">{{ $step }}</span>
                                    @if (! $loop->last)
                                        <flux:icon name="arrow-right" class="size-3.5 text-emerald-400" />
                                    @endif
                                @endforeach
                            </div>
                        </div>

                        <div class="rounded-3xl border border-white/10 bg-white/5 p-6">
                            <h3 class="font-display text-lg font-bold text-white">Proteksi keselamatan</h3>
                            <ul class="mt-4 space-y-3 text-sm text-slate-300">
                                @foreach ([
                                    'Overcurrent & short circuit: pemutus arus otomatis.',
                                    'Surge & grounding: proteksi petir dan arus bocor tanah.',
                                    'Thermal safety: sensor suhu real-time terhubung E-Stop.',
                                ] as $item)
                                    <li class="flex gap-3">
                                        <flux:icon name="check-circle" class="mt-0.5 size-5 shrink-0 text-emerald-400" />
                                        {{ $item }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="rounded-3xl border border-emerald-400/20 bg-emerald-500/10 p-6">
                            <p class="text-sm font-semibold text-emerald-300">Sertifikasi & kepatuhan</p>
                            <p class="mt-2 text-sm leading-relaxed text-slate-300">Instalasi mengikuti SNI dan Uji Sertifikat Laik Operasi (SLO) sebelum go live.</p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- User journey --}}
            <section class="mx-auto max-w-7xl px-4 py-20 sm:px-6 sm:py-28 lg:px-8">
                <div class="max-w-2xl">
                    <p class="text-sm font-semibold uppercase tracking-[0.2em] text-emerald-700">Pengalaman pengguna</p>
                    <h2 class="mt-3 font-display text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Empat langkah dari instalasi ke struk digital.</h2>
                    <p class="mt-4 text-slate-600">Alur aplikasi dirancang seamless agar pengguna bisa datang, mengisi, dan pergi tanpa antre kasir.</p>
                </div>

                <ol class="mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-4">
                    @foreach ([
                        ['device-phone-mobile', 'Instalasi & orientasi', 'Unduh aplikasi ringan 14,8 MB. Progres instalasi tampil instan.'],
                        ['map-pin', 'Login & pilih lokasi', 'OTP tanpa password, pilih profil EV, lalu pilih SPKLU dari dropdown.'],
                        ['chart-bar', 'Live monitoring', 'Pantau SoC, daya masuk, energi, suhu, durasi, dan live billing.'],
                        ['check-circle', 'Struk digital', 'Rincian kWh, tarif, service fee, dan total dibayar tersimpan permanen.'],
                    ] as $index => [$icon, $title, $description])
                        <li class="relative rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                            <span class="font-display text-4xl font-extrabold text-slate-100">0{{ $index + 1 }}</span>
                            <div class="mt-3 flex size-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                                <flux:icon :name="$icon" class="size-5" />
                            </div>
                            <h3 class="mt-3 font-display text-base font-bold text-slate-950">{{ $title }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $description }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>

            {{-- Investment packages --}}
            <section id="investasi" class="scroll-mt-24 border-y border-slate-200 bg-slate-50">
                <div class="mx-auto max-w-7xl px-4 py-20 sm:px-6 sm:py-28 lg:px-8">
                    <div class="mx-auto max-w-2xl text-center">
                        <p class="text-sm font-semibold uppercase tracking-[0.2em] text-emerald-700">Paket investasi</p>
                        <h2 class="mt-3 font-display text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Mulai dari skala urban atau flagship.</h2>
                        <p class="mt-4 text-slate-600">Dua paket standar untuk tipikal minimarket. Lahan non-standar bisa dihitung dengan formula ekspansi.</p>
                    </div>

                    <div class="mt-12 grid gap-6 lg:grid-cols-2">
                        <article class="flex flex-col rounded-3xl border border-slate-200 bg-white p-8 shadow-sm">
                            <div class="flex items-center justify-between gap-3">
                                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">Paket A</span>
                                <span class="text-xs text-slate-500">15–25 m²</span>
                            </div>
                            <h3 class="mt-4 font-display text-2xl font-bold text-slate-950">Urban / Standar Minimarket</h3>
                            <p class="mt-2 text-sm text-slate-600">Cocok untuk Alfamart/Indomaret tipikal dengan lahan parkir terbatas.</p>

                            <ul class="mt-5 space-y-2 text-sm text-slate-700">
                                @foreach ([
                                    '1 bay mobil AC 22 kW',
                                    '2 bay motor listrik 3,3 kW',
                                    'Panel distribusi, kanopi, epoxy lantai',
                                    'Tambah daya PLN 22 kVA, perizinan, SLO',
                                ] as $item)
                                    <li class="flex gap-2.5">
                                        <flux:icon name="check" class="mt-0.5 size-4 shrink-0 text-emerald-600" />
                                        {{ $item }}
                                    </li>
                                @endforeach
                            </ul>

                            <div class="mt-auto pt-6">
                                <p class="text-xs text-slate-500">Total investasi</p>
                                <p class="font-display text-3xl font-extrabold text-slate-950">Rp 147.000.000</p>
                            </div>
                        </article>

                        <article class="relative flex flex-col overflow-hidden rounded-3xl border border-emerald-500 bg-slate-950 p-8 text-white shadow-2xl shadow-emerald-900/20">
                            <div class="absolute -right-16 -top-16 size-64 rounded-full bg-emerald-500/20 blur-3xl"></div>
                            <div class="relative flex h-full flex-col">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="rounded-full bg-emerald-500 px-3 py-1 text-xs font-semibold text-slate-950">Paket B</span>
                                    <span class="text-xs text-slate-400">35–50 m²</span>
                                </div>
                                <h3 class="mt-4 font-display text-2xl font-bold">Flagship / Rest Area Hub</h3>
                                <p class="mt-2 text-sm text-slate-300">Untuk Indomaret Point, rest area, atau lokasi dengan traffic tinggi.</p>

                                <ul class="mt-5 space-y-2 text-sm text-slate-200">
                                    @foreach ([
                                        '1 bay mobil DC Fast 50 kW',
                                        '1 bay mobil AC 22 kW',
                                        '4 bay motor listrik',
                                        'Trafo komersial, kanopi baja, EEMBC multi-channel',
                                        'Tambah daya 66 kVA+, perizinan SLO/ESDM',
                                    ] as $item)
                                        <li class="flex gap-2.5">
                                            <flux:icon name="check" class="mt-0.5 size-4 shrink-0 text-emerald-400" />
                                            {{ $item }}
                                        </li>
                                    @endforeach
                                </ul>

                                <div class="mt-auto pt-6">
                                    <p class="text-xs text-slate-400">Total investasi</p>
                                    <p class="font-display text-3xl font-extrabold text-white">Rp 493.000.000</p>
                                </div>
                            </div>
                        </article>
                    </div>

                    <details class="group mt-6 rounded-2xl border border-slate-200 bg-white p-5">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-display text-base font-semibold text-slate-900 [&::-webkit-details-marker]:hidden">
                            Rincian harga komponen utama 2026
                            <flux:icon name="chevron-down" class="size-5 shrink-0 text-slate-500 transition group-open:rotate-180" />
                        </summary>
                        <div class="mt-4 grid gap-2 text-sm sm:grid-cols-2">
                            @foreach ([
                                ['AC Charger Motor (3,3 kW)', 'Rp 10.000.000'],
                                ['AC Charger Mobil (22 kW)', 'Rp 35.000.000'],
                                ['DC Fast Charger (50 kW)', 'Rp 220.000.000'],
                                ['DC Ultra Fast (120–200 kW)', 'Rp 550.000.000'],
                                ['EEMBC Controller & Meter', 'Rp 12.000.000'],
                                ['Panel Utama & Proteksi', 'Rp 25.000.000'],
                            ] as [$component, $price])
                                <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-4 py-2.5">
                                    <span class="text-slate-600">{{ $component }}</span>
                                    <span class="font-semibold text-slate-900">{{ $price }}</span>
                                </div>
                            @endforeach
                        </div>
                        <p class="mt-4 text-xs leading-relaxed text-slate-500">Formula ekspansi: <span class="font-medium text-slate-700">Bay Mobil = Floor((Luas × 0,60) / 12,5 m²)</span>, <span class="font-medium text-slate-700">Bay Motor = Floor((Luas × 0,20) / 2,5 m²)</span>. Estimasi RAB = (Bay Mobil × Rp 85 jt) + (Bay Motor × Rp 12 jt) + (Luas × Rp 1,1 jt) + fixed cost PLN/SLO Rp 50 jt.</p>
                    </details>
                </div>
            </section>

            {{-- ROI --}}
            <section class="mx-auto max-w-7xl px-4 py-20 sm:px-6 sm:py-28 lg:px-8">
                <div class="grid gap-12 lg:grid-cols-[0.9fr_1.1fr] lg:items-start">
                    <div class="lg:sticky lg:top-24">
                        <p class="text-sm font-semibold uppercase tracking-[0.2em] text-emerald-700">Proyeksi keuangan</p>
                        <h2 class="mt-3 font-display text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Margin dari service fee, listrik pass-through.</h2>
                        <p class="mt-4 text-slate-600">Contoh proyeksi Paket B dengan 12 sesi mobil dan 20 sesi motor per hari. Angka bersifat ilustratif, bukan jaminan pendapatan.</p>

                        <div class="mt-6 grid grid-cols-2 gap-3">
                            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                                <p class="text-xs text-slate-500">Payback period</p>
                                <p class="mt-1 font-display text-2xl font-bold text-slate-950">2,5 tahun</p>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                                <p class="text-xs text-slate-500">Estimasi yield / IRR</p>
                                <p class="mt-1 font-display text-2xl font-bold text-slate-950">39,5%</p>
                            </div>
                        </div>

                        <div class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
                            <p class="text-sm font-semibold text-emerald-800">Skema kemitraan</p>
                            <p class="mt-2 text-sm leading-relaxed text-emerald-900/80">Investor menyediakan CapEx 100%. Minimarket menyediakan lahan dan akses infrastruktur. Bagi hasil 70% investor / 30% pengelola minimarket (nett base), setara 10% gross.</p>
                        </div>
                    </div>

                    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-900/5 sm:p-8">
                        <h3 class="font-display text-lg font-bold text-slate-950">Proyeksi bulanan Paket B</h3>
                        <dl class="mt-5 space-y-3 text-sm">
                            @foreach ([
                                ['Penjualan energi listrik', 'Rp 31.070.000', false],
                                ['Pendapatan service fee', 'Rp 12.000.000', false],
                                ['Gross revenue', 'Rp 43.070.000', true],
                                ['HPP listrik PLN', '− Rp 22.500.000', false],
                                ['Bagi hasil minimarket (10% gross)', '− Rp 4.307.000', false],
                                ['Nett profit / bulan', 'Rp 16.263.000', true],
                                ['Nett profit / tahun', '± Rp 195.100.000', true],
                            ] as [$label, $value, $highlight])
                                <div class="flex items-center justify-between gap-3 rounded-xl px-4 py-3 {{ $highlight ? 'bg-emerald-50' : 'bg-slate-50' }}">
                                    <dt class="{{ $highlight ? 'font-semibold text-emerald-900' : 'text-slate-600' }}">{{ $label }}</dt>
                                    <dd class="font-display font-bold {{ $highlight ? 'text-emerald-700' : 'text-slate-900' }}">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>

                        <div class="mt-5 grid gap-2 text-xs text-slate-500 sm:grid-cols-2">
                            <p>Asumsi mobil: 12 sesi/hari × 30 kWh.</p>
                            <p>Asumsi motor: 20 sesi/hari × 3 kWh.</p>
                            <p>Tarif dasar listrik: Rp 2.466,78/kWh.</p>
                            <p>Service fee: Rp 25.000 mobil, Rp 5.000 motor.</p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Operator dashboard --}}
            <section class="border-y border-slate-200 bg-slate-50">
                <div class="mx-auto grid max-w-7xl gap-12 px-4 py-20 sm:px-6 sm:py-28 lg:grid-cols-2 lg:items-center lg:px-8">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-[0.2em] text-emerald-700">Dashboard operator</p>
                        <h2 class="mt-3 font-display text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Pantau SPKLU dari mana saja.</h2>
                        <p class="mt-4 text-slate-600">Pemilik dan investor mendapat dashboard web untuk memantau charger aktif, energi tersalurkan, transaksi, dan alert otomatis.</p>

                        <ul class="mt-6 space-y-3 text-sm text-slate-700">
                            @foreach ([
                                'Total charger aktif dan status real-time.',
                                'Energi tersalurkan hari ini dan total transaksi.',
                                'Alert otomatis untuk overheating atau power outage.',
                            ] as $item)
                                <li class="flex gap-3">
                                    <flux:icon name="check-circle" class="mt-0.5 size-5 shrink-0 text-emerald-600" />
                                    {{ $item }}
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-900/5">
                        <div class="flex items-center justify-between">
                            <p class="font-display text-sm font-bold text-slate-950">Ringkasan jaringan</p>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700">
                                <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                Live
                            </span>
                        </div>
                        <div class="mt-4 grid grid-cols-3 gap-3">
                            <div class="rounded-2xl bg-slate-50 p-3">
                                <p class="text-[11px] text-slate-500">Charger aktif</p>
                                <p class="mt-1 font-display text-xl font-bold text-slate-950">8</p>
                            </div>
                            <div class="rounded-2xl bg-slate-50 p-3">
                                <p class="text-[11px] text-slate-500">Energi hari ini</p>
                                <p class="mt-1 font-display text-xl font-bold text-slate-950">420 kWh</p>
                            </div>
                            <div class="rounded-2xl bg-slate-50 p-3">
                                <p class="text-[11px] text-slate-500">Transaksi</p>
                                <p class="mt-1 font-display text-xl font-bold text-slate-950">32</p>
                            </div>
                        </div>
                        <div class="mt-3 rounded-2xl border border-amber-200 bg-amber-50 p-4">
                            <div class="flex items-start gap-3">
                                <flux:icon name="exclamation-triangle" class="mt-0.5 size-5 shrink-0 text-amber-600" />
                                <div>
                                    <p class="text-sm font-semibold text-amber-900">Alert: suhu charger tinggi</p>
                                    <p class="mt-1 text-xs text-amber-800/80">DC-02 · 68°C · sistem menurunkan daya otomatis.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Roadmap --}}
            <section class="mx-auto max-w-7xl px-4 py-20 sm:px-6 sm:py-28 lg:px-8">
                <div class="max-w-2xl">
                    <p class="text-sm font-semibold uppercase tracking-[0.2em] text-emerald-700">Roadmap implementasi</p>
                    <h2 class="mt-3 font-display text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Dari feasibility ke go live.</h2>
                    <p class="mt-4 text-slate-600">Lima tahap eksekusi untuk membangun satu titik SPKLU Center.</p>
                </div>

                <ol class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    @foreach ([
                        ['Feasibility', 'Studi lokasi, layout, dan demand pasar di minimarket terpilih.'],
                        ['Electrical', 'Studi kelayakan dan ketersediaan beban jaringan PLN setempat.'],
                        ['Pilot', 'Instalasi 4–8 charger MVP untuk validasi operasional.'],
                        ['Certify', 'Pengurusan SNI dan Uji Sertifikat Laik Operasi (SLO).'],
                        ['Go Live', 'Peluncuran integrasi digital ke aplikasi pelanggan.'],
                    ] as $index => [$title, $description])
                        <li class="rounded-2xl border border-slate-200 bg-white p-5">
                            <span class="font-display text-3xl font-extrabold text-slate-100">0{{ $index + 1 }}</span>
                            <h3 class="mt-2 font-display text-base font-bold text-slate-950">{{ $title }}</h3>
                            <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $description }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>

            {{-- FAQ --}}
            <section id="faq" class="scroll-mt-24 border-t border-slate-200 bg-slate-50">
                <div class="mx-auto max-w-3xl px-4 py-20 sm:px-6 sm:py-28 lg:px-8">
                    <div class="text-center">
                        <p class="text-sm font-semibold uppercase tracking-[0.2em] text-emerald-700">FAQ</p>
                        <h2 class="mt-3 font-display text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Pertanyaan yang sering diajukan.</h2>
                    </div>

                    <div class="mt-10 space-y-3">
                        @foreach ([
                            [
                                'question' => 'Berapa investasi awal untuk membangun SPKLU?',
                                'answer' => 'Paket A (urban) mulai Rp 147.000.000 untuk 1 bay mobil AC 22 kW dan 2 bay motor. Paket B (flagship) Rp 493.000.000 untuk DC Fast 50 kW, AC 22 kW, dan 4 bay motor, termasuk trafo dan EEMBC multi-channel.',
                            ],
                            [
                                'question' => 'Siapa yang menyediakan lahan dan siapa yang menyediakan modal?',
                                'answer' => 'Minimarket sebagai host menyediakan lahan parkir dan akses infrastruktur dasar. Investor menyediakan CapEx 100%. EV Power Station mengelola instalasi, operasional, dan billing.',
                            ],
                            [
                                'question' => 'Bagaimana skema bagi hasilnya?',
                                'answer' => 'Bagi hasil berbasis nett: 70% untuk investor/operator EV dan 30% untuk pengelola minimarket. Pada proyeksi Paket B, ini setara dengan sekitar 10% dari gross revenue.',
                            ],
                            [
                                'question' => 'Berapa lama payback period-nya?',
                                'answer' => 'Proyeksi Paket B menunjukkan payback sekitar 2,5 tahun dengan asumsi 12 sesi mobil dan 20 sesi motor per hari. Hasil aktual bergantung pada traffic dan pemakaian.',
                            ],
                            [
                                'question' => 'Apakah instalasi aman dan tersertifikasi?',
                                'answer' => 'Instalasi mengikuti SNI dan wajib lulus Uji Sertifikat Laik Operasi (SLO). Sistem dilengkapi proteksi overcurrent, surge, grounding, thermal sensor, dan tombol E-Stop.',
                            ],
                            [
                                'question' => 'Bagaimana pengguna membayar?',
                                'answer' => 'Pengguna membayar cashless melalui QRIS atau e-wallet di aplikasi. EEMBC mencatat kWh, tarif, service fee, dan total dibayar, lalu menerbitkan struk digital yang tersimpan permanen.',
                            ],
                        ] as $faq)
                            <details class="group rounded-2xl border border-slate-200 bg-white p-5 open:border-emerald-200 open:shadow-sm">
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-display text-base font-semibold text-slate-900 [&::-webkit-details-marker]:hidden">
                                    {{ $faq['question'] }}
                                    <flux:icon name="chevron-down" class="size-5 shrink-0 text-slate-500 transition group-open:rotate-180" />
                                </summary>
                                <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ $faq['answer'] }}</p>
                            </details>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Final CTA --}}
            <section class="relative overflow-hidden bg-emerald-600">
                <div class="absolute -left-24 -top-24 size-72 rounded-full bg-white/10 blur-3xl"></div>
                <div class="absolute -bottom-24 -right-24 size-72 rounded-full bg-cyan-300/20 blur-3xl"></div>

                <div class="relative mx-auto max-w-4xl px-4 py-20 text-center sm:px-6 sm:py-24 lg:px-8">
                    <h2 class="font-display text-3xl font-extrabold tracking-tight text-white sm:text-4xl">Siap membangun SPKLU di minimarket Anda?</h2>
                    <p class="mx-auto mt-4 max-w-2xl text-emerald-50">Daftarkan lokasi atau diskusikan paket investasi dengan tim kami. Survei awal tanpa biaya.</p>
                    <p class="mt-3 text-sm text-emerald-50">Untuk pengguna EV, <a href="#cari-spklu" class="font-semibold underline underline-offset-4 hover:text-white">cari SPKLU terdekat</a>.</p>

                    <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                        <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-white px-6 py-3.5 text-sm font-semibold text-emerald-700 shadow-lg shadow-emerald-900/20 transition hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-emerald-600">
                            Daftarkan Lokasi
                            <flux:icon name="arrow-right" class="size-4" />
                        </a>
                        <a href="#investasi" class="inline-flex items-center justify-center gap-2 rounded-full border border-white/40 px-6 py-3.5 text-sm font-semibold text-white transition hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-emerald-600">
                            Lihat Paket Investasi
                        </a>
                    </div>
                </div>
            </section>
        </main>

        <footer class="bg-slate-950 text-slate-400">
            <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="grid gap-10 md:grid-cols-[1.5fr_1fr_1fr]">
                    <div>
                        <a href="{{ route('home') }}" class="flex items-center gap-2.5" aria-label="EV Power Station — beranda">
                            <span class="grid size-9 place-items-center rounded-xl bg-gradient-to-br from-emerald-500 to-cyan-600 text-white">
                                <flux:icon name="bolt" variant="solid" class="size-5" />
                            </span>
                            <span class="font-display text-base font-bold tracking-tight text-white">EV POWER STATION</span>
                        </a>
                        <p class="mt-4 max-w-sm text-sm leading-relaxed">SPKLU minimarket untuk mobil dan motor listrik. Aman, transparan, dan scalable — dari feasibility sampai go live.</p>
                    </div>

                    <div>
                        <h3 class="font-display text-sm font-semibold text-white">Untuk Mitra</h3>
                        <ul class="mt-4 space-y-2 text-sm">
                            <li><a href="#mitra" class="transition hover:text-white">Jadi Mitra</a></li>
                            <li><a href="#investasi" class="transition hover:text-white">Paket Investasi</a></li>
                            <li><a href="#teknologi" class="transition hover:text-white">Teknologi</a></li>
                            <li><a href="#faq" class="transition hover:text-white">FAQ</a></li>
                        </ul>
                    </div>

                    <div>
                        <h3 class="font-display text-sm font-semibold text-white">Untuk Pengguna</h3>
                        <ul class="mt-4 space-y-2 text-sm">
                            <li><a href="#cari-spklu" class="transition hover:text-white">Cari SPKLU</a></li>
                            <li><a href="{{ route('register') }}" class="transition hover:text-white">Daftar Akun</a></li>
                            <li><a href="{{ route('login') }}" class="transition hover:text-white">Masuk</a></li>
                            <li><a href="#untuk-pengguna" class="transition hover:text-white">Alur Pengisian</a></li>
                        </ul>
                    </div>
                </div>

                <div class="mt-10 flex flex-col gap-3 border-t border-white/10 pt-6 text-xs sm:flex-row sm:items-center sm:justify-between">
                    <p>&copy; {{ date('Y') }} EV Power Station. Seluruh hak cipta dilindungi.</p>
                    <p>Data pasar: SRUT 2025. Proyeksi keuangan bersifat ilustratif.</p>
                </div>
            </div>
        </footer>

        <script>
            document.querySelectorAll('[data-mobile-menu]').forEach((menu) => {
                const toggle = menu.querySelector('[data-menu-toggle]');
                const panel = menu.querySelector('[data-menu-panel]');
                const openIcon = menu.querySelector('[data-menu-icon-open]');
                const closeIcon = menu.querySelector('[data-menu-icon-close]');

                const setOpen = (open) => {
                    panel.classList.toggle('hidden', !open);
                    openIcon.classList.toggle('hidden', open);
                    closeIcon.classList.toggle('hidden', !open);
                    toggle.setAttribute('aria-expanded', String(open));
                    toggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
                };

                toggle.addEventListener('click', () => setOpen(panel.classList.contains('hidden')));
                panel.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setOpen(false)));
                document.addEventListener('click', (event) => {
                    if (!menu.contains(event.target)) {
                        setOpen(false);
                    }
                });
            });

            const stationList = document.querySelector('[data-station-list]');
            const stationSearch = document.querySelector('[data-station-search]');
            const stationEmpty = document.querySelector('[data-station-empty]');
            const locateButton = document.querySelector('[data-locate]');
            const locateStatus = document.querySelector('[data-locate-status]');

            const stationCards = () => Array.from(document.querySelectorAll('[data-station-card]'));

            if (stationSearch) {
                stationSearch.addEventListener('input', () => {
                    const query = stationSearch.value.trim().toLowerCase();
                    let visible = 0;

                    stationCards().forEach((card) => {
                        const match = card.dataset.search.includes(query);
                        card.classList.toggle('hidden', !match);

                        if (match) {
                            visible++;
                        }
                    });

                    if (stationEmpty) {
                        stationEmpty.classList.toggle('hidden', visible > 0);
                    }
                });
            }

            if (locateButton && stationList) {
                locateButton.addEventListener('click', () => {
                    if (!navigator.geolocation) {
                        locateStatus.textContent = 'Perangkat ini tidak mendukung lokasi.';
                        return;
                    }

                    locateStatus.textContent = 'Mencari lokasi Anda...';

                    navigator.geolocation.getCurrentPosition(
                        (position) => {
                            const { latitude, longitude } = position.coords;
                            const cards = stationCards();

                            cards.forEach((card) => {
                                const lat = Number(card.dataset.lat);
                                const lng = Number(card.dataset.lng);

                                if (!lat || !lng) {
                                    return;
                                }

                                const distance = haversine(latitude, longitude, lat, lng);
                                const distanceEl = card.querySelector('[data-distance]');

                                if (distanceEl) {
                                    distanceEl.textContent = `${distance.toFixed(1)} km`;
                                    distanceEl.classList.remove('hidden');
                                }

                                card.dataset.distance = distance;
                            });

                            cards.sort((a, b) => Number(a.dataset.distance ?? Infinity) - Number(b.dataset.distance ?? Infinity));
                            cards.forEach((card) => stationList.appendChild(card));
                            locateStatus.textContent = 'Diurutkan dari lokasi terdekat.';
                        },
                        () => {
                            locateStatus.textContent = 'Lokasi tidak tersedia. Gunakan pencarian manual.';
                        },
                        { enableHighAccuracy: false, timeout: 8000, maximumAge: 300000 },
                    );
                });
            }

            function haversine(lat1, lon1, lat2, lon2) {
                const toRad = (value) => (value * Math.PI) / 180;
                const earthRadius = 6371;
                const dLat = toRad(lat2 - lat1);
                const dLon = toRad(lon2 - lon1);
                const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;

                return 2 * earthRadius * Math.asin(Math.sqrt(a));
            }
        </script>
    </body>
</html>
