<?php

namespace Database\Seeders;

use App\Models\Airline;
use App\Models\Country;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;


class AirlineSeeder extends Seeder
{
    /**
     * Faktor harga simulasi per maskapai (dipakai fn_harga_tiket): maskapai full service
     * lebih mahal dari maskapai berbiaya rendah (LCC). Maskapai lain memakai 1,00.
     *
     * @var array<string, float>
     */
    public const PRICE_FACTORS = [
        'SQ' => 1.50, 'GA' => 1.35, 'MH' => 1.30, 'TG' => 1.30, 'VN' => 1.25, 'PR' => 1.25, 'BI' => 1.25,
        'PG' => 1.20, 'QV' => 1.15, 'ID' => 1.10, 'QH' => 1.10, 'UB' => 1.10, '8M' => 1.10, 'K6' => 1.10,
        'IP' => 1.05, '2P' => 1.05, 'IL' => 1.05, 'IW' => 1.00, 'QG' => 0.95, 'SJ' => 0.95, 'IN' => 0.95,
        'FY' => 0.95, 'VU' => 0.95, 'JT' => 0.90, '8B' => 0.90, 'TR' => 0.90, 'SL' => 0.90, 'D7' => 0.90,
        'XJ' => 0.90, 'DG' => 0.90, 'BL' => 0.90, 'QZ' => 0.85, 'AK' => 0.85, 'FD' => 0.85, 'Z2' => 0.85,
        'KT' => 0.85, 'IU' => 0.85, 'VJ' => 0.85, 'VZ' => 0.85, '5J' => 0.85, 'DD' => 0.85,
    ];

    public function run(): void
    {
        $file = database_path('data/asean_airlines.json');

        if (! file_exists($file)) {
            throw new RuntimeException("Dataset maskapai tidak ditemukan: {$file}");
        }

        $airlines = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        $countries = Country::query()->pluck('code')->all();
        $total = 0;

        foreach ($airlines as $row) {
            $iata = strtoupper(trim((string) ($row['iata'] ?? '')));
            $country = strtoupper(trim((string) ($row['country_code'] ?? '')));

            if ($iata === '' || ! in_array($country, $countries, true)) {
                continue;
            }

            Airline::query()->updateOrCreate(
                ['iata_code' => $iata],
                [
                    'icao_code' => $row['icao'] ? strtoupper($row['icao']) : null,
                    'name' => self::normalizeName((string) $row['name']),
                    'country_code' => $country,
                    'logo_url' => $row['logo_url'] ?? null,
                    'price_factor' => self::PRICE_FACTORS[$iata] ?? 1.00,
                    'is_active' => true,
                ],
            );

            $total++;
        }

        $this->command?->info("Berhasil menyimpan {$total} maskapai.");
    }

    private static function normalizeName(string $name): string
    {
        $name = trim($name);

        return $name === mb_strtoupper($name) || $name === mb_strtolower($name) ? Str::title(mb_strtolower($name)) : $name;
    }
}