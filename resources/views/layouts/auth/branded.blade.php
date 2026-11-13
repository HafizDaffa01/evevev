<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}</title>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <link rel="preload" href="/fonts/outfit-700.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="/fonts/work-sans-400.woff2" as="font" type="font/woff2" crossorigin>
    </head>
    <body class="font-body min-h-svh bg-white text-slate-900 antialiased selection:bg-emerald-200 selection:text-emerald-950 [--color-accent:#059669] [--color-accent-content:#047857] [--color-accent-foreground:#ffffff]">
        <div class="grid min-h-svh lg:grid-cols-[1.05fr_0.95fr]">
            <aside class="relative hidden flex-col justify-between overflow-hidden bg-slate-950 p-10 text-white lg:flex xl:p-14">
                <div class="absolute -right-32 -top-32 size-96 rounded-full bg-emerald-500/20 blur-3xl"></div>
                <div class="absolute -bottom-32 -left-32 size-96 rounded-full bg-cyan-400/10 blur-3xl"></div>

                <div class="relative">
                    <a href="{{ route('home') }}" class="flex items-center gap-2.5" aria-label="EV Power Station — beranda">
                        <span class="grid size-10 place-items-center rounded-xl bg-gradient-to-br from-emerald-500 to-cyan-600 text-white shadow-lg shadow-emerald-600/20">
                            <flux:icon name="bolt" variant="solid" class="size-6" />
                        </span>
                        <span class="flex flex-col leading-none">
                            <span class="font-display text-base font-bold tracking-tight text-white">EV POWER STATION</span>
                            <span class="mt-1 text-[10px] font-medium uppercase tracking-[0.18em] text-slate-400">SPKLU Minimarket · 2026</span>
                        </span>
                    </a>

                    <h2 class="mt-16 max-w-md font-display text-4xl font-extrabold leading-[1.1] tracking-tight xl:text-5xl">
                        Charge di minimarket terdekat, atau jadikan minimarket Anda SPKLU.
                    </h2>
                    <p class="mt-5 max-w-md text-sm leading-relaxed text-slate-300">
                        Satu akun untuk pengguna EV dan pemilik minimarket. Cari SPKLU, mulai charging, atau kelola kemitraan dari satu tempat.
                    </p>

                    <ul class="mt-8 space-y-3 text-sm text-slate-200">
                        @foreach ([
                            'Cari SPKLU terdekat dan pantau ketersediaan charger.',
                            'Mulai sesi, bayar cashless, dan dapatkan struk digital.',
                            'Pemilik minimarket: daftarkan lokasi dan pantau pendapatan.',
                        ] as $item)
                            <li class="flex gap-3">
                                <flux:icon name="check-circle" class="mt-0.5 size-5 shrink-0 text-emerald-400" />
                                {{ $item }}
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="relative mt-10">
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-white/60">SPKLU terdekat</span>
                            <span class="inline-flex items-center gap-1.5 font-semibold text-emerald-400">
                                <span class="size-1.5 rounded-full bg-emerald-400"></span>
                                2/2 tersedia
                            </span>
                        </div>
                        <p class="mt-2 font-display text-base font-bold text-white">Indomaret Point · Yogyakarta</p>
                        <p class="mt-1 text-xs text-slate-400">DC Fast 50 kW · 24 Jam</p>
                    </div>
                    <p class="mt-4 text-xs text-slate-500">Data pasar: SRUT 2025. Proyeksi keuangan bersifat ilustratif.</p>
                </div>
            </aside>

            <div class="flex min-h-svh flex-col">
                <div class="flex items-center justify-between px-6 py-5 sm:px-10">
                    <a href="{{ route('home') }}" class="flex items-center gap-2.5 lg:hidden" aria-label="EV Power Station — beranda">
                        <span class="grid size-9 place-items-center rounded-xl bg-gradient-to-br from-emerald-500 to-cyan-600 text-white">
                            <flux:icon name="bolt" variant="solid" class="size-5" />
                        </span>
                        <span class="font-display text-sm font-bold tracking-tight text-slate-950">EV POWER STATION</span>
                    </a>

                    <a href="{{ route('home') }}" class="ml-auto inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-slate-900">
                        <flux:icon name="arrow-left" class="size-4" />
                        Kembali ke beranda
                    </a>
                </div>

                <div class="flex flex-1 items-center justify-center px-6 pb-10 sm:px-10">
                    <div class="w-full max-w-md">
                        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-900/5 sm:p-8">
                            {{ $slot }}
                        </div>
                    </div>
                </div>

                <div class="px-6 pb-6 text-center text-xs text-slate-400 sm:px-10">
                    &copy; {{ date('Y') }} EV Power Station. Seluruh hak cipta dilindungi.
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
