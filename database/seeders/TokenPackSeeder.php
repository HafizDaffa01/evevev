<?php

namespace Database\Seeders;

use App\Models\TokenPack;
use Illuminate\Database\Seeder;

class TokenPackSeeder extends Seeder
{
    /**
     * Seed the kWh token packs sold to drivers.
     */
    public function run(): void
    {
        $packs = [
            ['name' => 'Paket Hemat 10 kWh', 'price_idr' => 25000, 'energy_kwh' => 10, 'bonus_kwh' => 0],
            ['name' => 'Paket Harian 20 kWh', 'price_idr' => 50000, 'energy_kwh' => 20, 'bonus_kwh' => 1],
            ['name' => 'Paket Mingguan 50 kWh', 'price_idr' => 120000, 'energy_kwh' => 50, 'bonus_kwh' => 5],
            ['name' => 'Paket Bulanan 100 kWh', 'price_idr' => 230000, 'energy_kwh' => 100, 'bonus_kwh' => 15],
            ['name' => 'Paket Fleet 200 kWh', 'price_idr' => 450000, 'energy_kwh' => 200, 'bonus_kwh' => 40],
        ];

        foreach ($packs as $index => $pack) {
            TokenPack::query()->updateOrCreate(
                ['name' => $pack['name']],
                [...$pack, 'is_active' => true, 'sort_order' => $index],
            );
        }
    }
}
