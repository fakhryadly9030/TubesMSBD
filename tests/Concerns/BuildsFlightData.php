<?php

namespace Tests\Concerns;

use App\Models\Airline;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\User;
use App\Services\WalletService;
use Carbon\CarbonInterface;

/** Data uji: bandara, maskapai, penerbangan, dan saldo pengguna. */
trait BuildsFlightData
{
    protected function airport(string $iata, string $icao, string $city, float $lat, float $lng, string $timezone = 'Asia/Jakarta'): Airport
    {
        return Airport::query()->firstOrCreate(['iata_code' => $iata], [
            'name' => "{$city} International Airport",
            'icao_code' => $icao,
            'type' => 'large_airport',
            'municipality' => $city,
            'iso_country' => 'Indonesia',
            'timezone' => $timezone,
            'latitude_deg' => $lat,
            'longitude_deg' => $lng,
            'scheduled_service' => 'yes',
        ]);
    }

    protected function airline(string $iata = 'GA', string $name = 'Garuda'): Airline
    {
        return Airline::query()->firstOrCreate(['iata_code' => $iata], [
            'icao_code' => $iata === 'GA' ? 'GIA' : null,
            'name' => $name,
            'country_code' => 'ID',
            'logo_url' => null,
        ]);
    }

    /** @param  array<string, mixed>  $overrides */
    protected function flight(array $overrides = [], ?CarbonInterface $departure = null): Flight
    {
        $from = $this->airport('CGK', 'WIII', 'Jakarta', -6.1255, 106.6559);
        $to = $this->airport('DPS', 'WADD', 'Denpasar', -8.7482, 115.1672, 'Asia/Makassar');
        $departure ??= now()->addDays(2)->setTime(1, 0);

        return Flight::query()->create(array_merge([
            'airline_id' => $this->airline()->id,
            'flight_number' => '410',
            'flight_iata' => 'GA410',
            'departure_airport_id' => $from->airport_id,
            'arrival_airport_id' => $to->airport_id,
            'flight_date' => $departure->copy()->setTimezone('Asia/Jakarta')->toDateString(),
            'departure_at' => $departure->copy()->utc(),
            'arrival_at' => $departure->copy()->addMinutes(110)->utc(),
            'status' => 'scheduled',
            'base_price' => 1_000_000,
            'seats_total' => 100,
            'seats_available' => 100,
            'source' => 'airlabs',
        ], $overrides));
    }

    /** Isi saldo lewat alur resmi (top up + procedure), karena saldo tidak boleh diubah langsung. */
    protected function fundUser(User $user, int $amount): void
    {
        $service = app(WalletService::class);

        while ($amount > 0) {
            $part = min($amount, WalletService::MAX_TOPUP);
            $service->confirmTopup($user, $service->createTopup($user, $part, 'bca_va'));
            $amount -= $part;
        }

        $user->refresh();
    }
}
