<x-layouts::auth :title="__('Konfirmasi password')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            title="Konfirmasi password"
            description="Area aman. Konfirmasi password sebelum melanjutkan."
        />

        <x-auth-session-status :status="session('status')" />

        <form method="POST" action="{{ route('password.confirm.store') }}" class="flex flex-col gap-5">
            @csrf

            <flux:input
                name="password"
                label="Password"
                type="password"
                required
                autocomplete="current-password"
                placeholder="Password"
                viewable
            />

            <flux:button variant="primary" type="submit" class="w-full" data-test="confirm-password-button">
                Konfirmasi
            </flux:button>
        </form>
    </div>
</x-layouts::auth>
