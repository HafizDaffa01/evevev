<?php

namespace App\Http\Controllers;

use App\Enums\ChargerType;
use App\Models\Station;
use App\Models\Tariff;
use Illuminate\Contracts\View\View;

class LandingController extends Controller
{
    /**
     * Show the public landing page.
     */
    public function __invoke(): View
    {
        return view('welcome', [
            'title' => 'SPKLU Minimarket untuk Mitra & Pengguna EV',
            'tariffs' => Tariff::query()
                ->active()
                ->orderBy('energy_price_per_kwh')
                ->get()
                ->map(fn (Tariff $tariff): array => [
                    'name' => $tariff->name,
                    'price' => (float) $tariff->energy_price_per_kwh,
                    'service_fee' => $tariff->service_fee,
                    'power' => match ($tariff->charger_type) {
                        ChargerType::AcSlow => '≤ 3,7 kW',
                        ChargerType::AcMedium => '≤ 22 kW',
                        ChargerType::DcFast => '50–120 kW',
                        ChargerType::DcUltraFast => '120–200+ kW',
                    },
                    'duration' => match ($tariff->charger_type) {
                        ChargerType::AcSlow => '3–5 jam',
                        ChargerType::AcMedium => '2–4 jam',
                        ChargerType::DcFast => '30–60 menit',
                        ChargerType::DcUltraFast => '15–30 menit',
                    },
                    'target' => match ($tariff->charger_type) {
                        ChargerType::AcSlow => 'Motor listrik & fleet roda dua',
                        ChargerType::AcMedium => 'Mobil penumpang / parkir lama',
                        ChargerType::DcFast => 'Mobil penumpang, public charging',
                        ChargerType::DcUltraFast => 'Mobil penumpang, high turnover',
                    },
                    'icon' => match ($tariff->charger_type) {
                        ChargerType::AcSlow => 'battery-50',
                        ChargerType::AcMedium => 'battery-100',
                        ChargerType::DcFast => 'bolt',
                        ChargerType::DcUltraFast => 'sparkles',
                    },
                    'popular' => $tariff->charger_type === ChargerType::DcFast,
                ]),
            'stations' => Station::query()
                ->active()
                ->withCount([
                    'chargers',
                    'chargers as available_chargers_count' => fn ($query) => $query->available(),
                ])
                ->orderBy('name')
                ->get()
                ->map(fn (Station $station): array => [
                    'name' => $station->name,
                    'brand' => $station->brand,
                    'address' => $station->address,
                    'city' => $station->city,
                    'operating_hours' => $station->operating_hours,
                    'latitude' => $station->latitude,
                    'longitude' => $station->longitude,
                    'chargers' => $station->chargers_count,
                    'available_chargers' => $station->available_chargers_count,
                ]),
        ]);
    }
}
