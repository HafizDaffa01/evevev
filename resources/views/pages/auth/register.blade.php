<x-layouts::auth :title="__('Daftar')">
    <noscript>
        <style>
            [data-step-panel] {
                display: flex !important;
            }
        </style>
    </noscript>

    @php
        $initialStep = match (true) {
            $errors->hasAny(['password', 'password_confirmation']) => 3,
            $errors->hasAny(['role', 'station_name', 'station_brand', 'station_address', 'station_city', 'station_province', 'station_postal_code', 'station_operating_hours']) => 2,
            default => 1,
        };
    @endphp

    <div class="flex flex-col gap-6" data-register-wizard data-step="{{ $initialStep }}">
        <x-auth-header
            title="Buat akun EV Power Station"
            description="Tiga langkah singkat. Satu akun untuk pengguna EV dan mitra minimarket."
        />

        <x-auth-session-status :status="session('status')" />

        <div>
            <div class="flex items-center justify-between text-xs font-medium text-slate-500">
                <span data-step-label>Langkah {{ $initialStep }} dari 3</span>
                <span data-step-name></span>
            </div>
            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100">
                <div data-step-bar class="h-full rounded-full bg-emerald-600 transition-all duration-300" style="width: {{ ($initialStep / 3) * 100 }}%"></div>
            </div>
        </div>

        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-6" data-register-form novalidate>
            @csrf

            <div data-step-panel="1" class="flex flex-col gap-5">
                <flux:input
                    name="name"
                    label="Nama lengkap"
                    :value="old('name')"
                    type="text"
                    required
                    autofocus
                    autocomplete="name"
                    placeholder="Nama lengkap"
                />

                <flux:input
                    name="email"
                    label="Alamat email"
                    :value="old('email')"
                    type="email"
                    required
                    autocomplete="email"
                    placeholder="email@example.com"
                />

                <flux:input
                    name="phone"
                    label="Nomor HP"
                    :value="old('phone')"
                    type="tel"
                    autocomplete="tel"
                    placeholder="081234567890"
                />

                <p data-step-error="1" class="hidden rounded-xl bg-red-50 px-4 py-3 text-sm font-medium text-red-700"></p>

                <button
                    type="button"
                    data-step-next
                    class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-emerald-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-emerald-600/25 transition hover:bg-emerald-700"
                >
                    Lanjut
                    <flux:icon name="arrow-right" class="size-4" />
                </button>
            </div>

            <div data-step-panel="2" class="hidden flex-col gap-5">
                <flux:radio.group name="role" variant="cards" label="Daftar sebagai" class="flex-col">
                    <flux:radio
                        value="user"
                        :checked="old('role', 'user') === 'user'"
                        icon="user"
                        label="Pengguna EV"
                        description="Cari SPKLU, mulai charging, dan kelola pembayaran."
                    />
                    <flux:radio
                        value="owner"
                        :checked="old('role') === 'owner'"
                        icon="building-storefront"
                        label="Mitra minimarket"
                        description="Daftarkan lokasi dan pantau pendapatan SPKLU."
                    />
                </flux:radio.group>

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

                <div class="flex gap-3">
                    <button
                        type="button"
                        data-step-prev
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-full border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50"
                    >
                        <flux:icon name="arrow-left" class="size-4" />
                        Kembali
                    </button>
                    <button
                        type="button"
                        data-step-next
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-full bg-emerald-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-emerald-600/25 transition hover:bg-emerald-700"
                    >
                        Lanjut
                        <flux:icon name="arrow-right" class="size-4" />
                    </button>
                </div>
            </div>

            <div data-step-panel="3" class="hidden flex-col gap-5">
                <flux:input
                    name="password"
                    label="Password"
                    type="password"
                    required
                    autocomplete="new-password"
                    placeholder="Password"
                    passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                    viewable
                />

                <flux:input
                    name="password_confirmation"
                    label="Konfirmasi password"
                    type="password"
                    required
                    autocomplete="new-password"
                    placeholder="Ulangi password"
                    passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                    viewable
                />

                <p data-step-error="3" class="hidden rounded-xl bg-red-50 px-4 py-3 text-sm font-medium text-red-700"></p>

                <div class="flex gap-3">
                    <button
                        type="button"
                        data-step-prev
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-full border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50"
                    >
                        <flux:icon name="arrow-left" class="size-4" />
                        Kembali
                    </button>
                    <flux:button type="submit" variant="primary" class="flex-1" data-test="register-user-button">
                        Buat akun
                    </flux:button>
                </div>
            </div>
        </form>

        <div class="text-center text-sm text-slate-500">
            Sudah punya akun?
            <flux:link :href="route('login')" wire:navigate class="font-semibold">
                Masuk
            </flux:link>
        </div>
    </div>

    <script>
        document.querySelectorAll('[data-register-wizard]').forEach((wizard) => {
            const form = wizard.querySelector('[data-register-form]');
            const panels = Array.from(wizard.querySelectorAll('[data-step-panel]'));
            const label = wizard.querySelector('[data-step-label]');
            const name = wizard.querySelector('[data-step-name]');
            const bar = wizard.querySelector('[data-step-bar]');
            const total = panels.length;
            const names = { 1: 'Identitas', 2: 'Peran', 3: 'Keamanan' };
            let step = Number(wizard.dataset.step) || 1;

            const showErrors = (number, message) => {
                const el = wizard.querySelector(`[data-step-error="${number}"]`);

                if (!el) {
                    return;
                }

                el.textContent = message;
                el.classList.toggle('hidden', !message);
            };

            const render = () => {
                panels.forEach((panel) => {
                    const active = Number(panel.dataset.stepPanel) === step;
                    panel.classList.toggle('hidden', !active);
                    panel.classList.toggle('flex', active);
                });

                label.textContent = `Langkah ${step} dari ${total}`;
                name.textContent = names[step] ?? '';
                bar.style.width = `${(step / total) * 100}%`;

                const focus = wizard.querySelector(`[data-step-panel="${step}"] input:not([type=hidden])`);
                focus?.focus({ preventScroll: true });
            };

            const field = (name) => form.querySelector(`[name="${name}"]`);

            const ownerLocation = wizard.querySelector('[data-owner-location]');
            const roleGroup = form.querySelector('ui-radio-group[name="role"]');

            // Flux renders radios as <ui-radio> custom elements, so the selected
            // role is read from the data-checked attribute (or the hidden input).
            const selectedRole = () => {
                const checked = roleGroup?.querySelector('ui-radio[data-checked]');

                if (checked) {
                    return checked.getAttribute('value');
                }

                return form.querySelector('input[name="role"]')?.value;
            };

            const syncOwnerLocation = () => {
                const selected = selectedRole();

                if (!ownerLocation || !selected) {
                    return;
                }

                ownerLocation.style.display = selected === 'owner' ? 'flex' : 'none';
            };

            form.addEventListener('change', (event) => {
                if (event.target === roleGroup || roleGroup?.contains(event.target)) {
                    syncOwnerLocation();
                }
            });

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', syncOwnerLocation);
            } else {
                syncOwnerLocation();
            }

            const validateStepTwo = () => {
                if (selectedRole() !== 'owner') {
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

            const validateStepOne = () => {
                const name = field('name');
                const email = field('email');

                if (!name?.value.trim()) {
                    showErrors(1, 'Nama lengkap wajib diisi.');
                    return false;
                }

                if (!email?.value.trim() || !email.checkValidity()) {
                    showErrors(1, 'Masukkan alamat email yang valid.');
                    return false;
                }

                showErrors(1, '');
                return true;
            };

            const validateStepThree = () => {
                const password = field('password');
                const confirmation = field('password_confirmation');

                if ((password?.value.length ?? 0) < 8) {
                    showErrors(3, 'Password minimal 8 karakter.');
                    return false;
                }

                if (password.value !== confirmation?.value) {
                    showErrors(3, 'Konfirmasi password tidak cocok.');
                    return false;
                }

                showErrors(3, '');
                return true;
            };

            wizard.querySelectorAll('[data-step-next]').forEach((button) => {
                button.addEventListener('click', () => {
                    if (step === 1 && !validateStepOne()) {
                        return;
                    }

                    if (step === 2 && !validateStepTwo()) {
                        return;
                    }

                    if (step < total) {
                        step++;
                        render();
                    }
                });
            });

            wizard.querySelectorAll('[data-step-prev]').forEach((button) => {
                button.addEventListener('click', () => {
                    if (step > 1) {
                        step--;
                        render();
                    }
                });
            });

            form.addEventListener('keydown', (event) => {
                if (event.key !== 'Enter' || event.target.tagName === 'TEXTAREA') {
                    return;
                }

                event.preventDefault();

                if (step < total) {
                    if (step === 1 && !validateStepOne()) {
                        return;
                    }

                    if (step === 2 && !validateStepTwo()) {
                        return;
                    }

                    step++;
                    render();
                } else {
                    form.requestSubmit();
                }
            });

            form.addEventListener('submit', (event) => {
                if (!validateStepThree()) {
                    event.preventDefault();
                }
            });

            render();
        });
    </script>
</x-layouts::auth>
