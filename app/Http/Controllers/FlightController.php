<?php

namespace App\Http\Controllers;

use App\Support\DummyData;
use Illuminate\Http\Request;

class FlightController extends Controller
{
    public function index(Request $request)
    {
        $date = $request->query('date', now()->addDay()->toDateString());
        $from = strtoupper((string) $request->query('from'));
        $to = strtoupper((string) $request->query('to'));
        $airline = strtoupper((string) $request->query('airline'));

        $flights = DummyData::flights($date)
            ->when($from, fn ($c) => $c->where('from', $from))
            ->when($to, fn ($c) => $c->where('to', $to))
            ->when($airline, fn ($c) => $c->filter(fn ($f) => $f['airline']['code'] === $airline))
            ->sortBy($request->query('sort') === 'price' ? 'price' : fn ($f) => $f['depart']->timestamp)
            ->values();

        return view('flights.index', [
            'flights' => $flights,
            'airports' => DummyData::airports(),
            'airlines' => DummyData::airlines(),
            'filters' => compact('date', 'from', 'to', 'airline') + ['sort' => $request->query('sort', 'time')],
        ]);
    }

    /** Detail penerbangan + pilih kelas dan jumlah penumpang. */
    public function show(Request $request, int $id)
    {
        $date = $request->query('date', now()->addDay()->toDateString());
        $flight = DummyData::flight($id, $date) ?? abort(404);

        return view('flights.show', [
            'flight' => $flight,
            'date' => $date,
            'airports' => DummyData::airports(),
            'classes' => DummyData::seatClasses(),
        ]);
    }
}
