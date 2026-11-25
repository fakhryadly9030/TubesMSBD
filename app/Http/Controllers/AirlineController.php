<?php

namespace App\Http\Controllers;

use App\Models\Airline;
use App\Models\Airport;
use App\Models\Country;
use App\Models\Views\FlightSchedule;
use App\Services\FlightSyncService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AirlineController extends Controller
{
    public function __construct(private FlightSyncService $sync) {}

    public function index(Request $request): View
    {
        $country = strtoupper((string) $request->query('negara'));

        $airlines = Airline::query()
            ->active()
            ->with('country')
            ->withCount(['flights as upcoming_flights_count' => fn ($query) => $query->where('departure_at', '>', now())])
            ->when($country !== '', fn ($query) => $query->where('country_code', $country))
            ->orderByDesc('upcoming_flights_count')
            ->orderBy('name')
            ->get();

        return view('airlines.index', [
            'airlines' => $airlines,
            'countries' => Country::query()->withCount(['airlines' => fn ($query) => $query->active()])->orderBy('name')->get(),
            'country' => $country,
        ]);
    }

    public function show(string $code): View
    {
        $airline = Airline::query()->with('country')->where('iata_code', strtoupper($code))->firstOrFail();

        return view('airlines.show', [
            'airline' => $airline,
            'airports' => Airport::query()
                ->whereIn('airport_id', $airline->flights()->select('departure_airport_id'))
                ->orderBy('municipality')
                ->get(),
            'flights' => FlightSchedule::query()
                ->where('airline_id', $airline->id)
                ->where('departure_at', '>', now())
                ->orderBy('departure_at')
                ->limit(20)
                ->get(),
        ]);
    }

    /** Papan keberangkatan & kedatangan sebuah bandara (diperbarui dari AirLabs bila basi). */
    public function byAirport(string $iata): View
    {
        $airport = Airport::query()->where('iata_code', strtoupper($iata))->firstOrFail();
        $this->sync->refreshIfStale($airport->iata_code);

        $window = [now()->subHours(3), now()->addHours(24)];

        $departures = FlightSchedule::query()
            ->where('departure_airport_id', $airport->airport_id)
            ->whereBetween('departure_at', $window)
            ->orderBy('departure_at')
            ->get();

        $arrivals = FlightSchedule::query()
            ->where('arrival_airport_id', $airport->airport_id)
            ->whereBetween('arrival_at', $window)
            ->orderBy('arrival_at')
            ->get();

        return view('airlines.by-airport', [
            'airport' => $airport,
            'airlines' => Airline::query()
                ->whereIn('id', $departures->pluck('airline_id')->merge($arrivals->pluck('airline_id'))->unique())
                ->orderBy('name')
                ->get(),
            'departures' => $departures,
            'arrivals' => $arrivals,
            'lastSyncedAt' => $this->sync->lastSyncedAt($airport->iata_code),
        ]);
    }
}
