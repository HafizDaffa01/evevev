<x-layouts::auth :title="__('Lupa password')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            title="Lupa password"
            description="Masukkan email Anda untuk menerima tautan reset password."
        />

        <x-auth-session-status :status="session('status')" />

        <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-5">
            @csrf

            <flux:input
                name="email"
                label="Alamat email"
                type="email"
                required
                autofocus
                placeholder="email@example.com"
            />

            <flux:button variant="primary" type="submit" class="w-full" data-test="email-password-reset-link-button">
                Kirim tautan reset
            </flux:button>
        </form>

        <div class="text-center text-sm text-slate-500">
            Atau kembali ke
            <flux:link :href="route('login')" wire:navigate class="font-semibold">
                masuk
            </flux:link>
        </div>
    </div>
</x-layouts::auth>
