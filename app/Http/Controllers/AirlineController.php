<?php

namespace App\Http\Controllers;

use App\Support\DummyData;

class AirlineController extends Controller
{
    public function index()
    {
        return view('airlines.index', ['airlines' => DummyData::airlines()]);
    }

    public function show(string $code)
    {
        $airline = DummyData::airlines()->get(strtoupper($code)) ?? abort(404);

        return view('airlines.show', [
            'airline' => $airline,
            'airports' => DummyData::airports()->only($airline['hubs']),
            'flights' => DummyData::flights()->filter(fn ($f) => $f['airline']['code'] === $airline['code'])->values(),
        ]);
    }

    /** Daftar maskapai yang beroperasi di satu bandara. */
    public function byAirport(string $iata)
    {
        $airport = DummyData::airports()->get(strtoupper($iata)) ?? abort(404);

        return view('airlines.by-airport', [
            'airport' => $airport,
            'airlines' => DummyData::airlinesAt($airport['iata']),
            'departures' => DummyData::flights()->where('from', $airport['iata'])->values(),
            'arrivals' => DummyData::flights()->where('to', $airport['iata'])->values(),
        ]);
    }
}
