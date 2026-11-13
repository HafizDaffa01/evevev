<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Only the admin account and reference data are seeded. Owners, drivers,
     * stations, and chargers are created through the application or the database.
     */
    public function run(): void
    {
        $this->call([
            TariffSeeder::class,
            TokenPackSeeder::class,
        ]);

        $admin = User::factory()->admin()->create([
            'name' => 'Admin EV Power Station',
            'email' => 'admin@evpower.test',
        ]);

        $this->command?->info("Admin account: {$admin->email} (password: password)");
    }
}
