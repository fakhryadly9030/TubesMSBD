<?php

namespace App\Http\Controllers;

use App\Models\Airline;
use App\Models\Airport;
use App\Models\Log\FlightStatusLog;
use App\Models\SeatClass;
use App\Models\Views\FlightSchedule;
use App\Services\AirLabsClient;
use App\Services\FlightSyncService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Throwable;

/**
 * Pencarian jadwal (view v_jadwal_penerbangan) dan status real-time.
 */
class FlightController extends Controller
{
    public function __construct(private FlightSyncService $sync, private AirLabsClient $airLabs) {}

    public function index(Request $request): View
    {
        $today = now('Asia/Jakarta')->toDateString();
        $requestedDate = $this->parseDate($request->query('date'));
        $date = $requestedDate !== null && $requestedDate > $today ? $requestedDate : $today;
        $from = $this->code($request->query('from'));
        $to = $this->code($request->query('to'));
        $airline = $this->code($request->query('airline'));
        $sort = $request->query('sort') === 'price' ? 'price' : 'time';

        if ($from !== '') {
            $this->sync->refreshIfStale($from);
        }

        $filtered = fn () => FlightSchedule::query()
            ->bookable()
            ->when($from !== '', fn ($query) => $query->where('dep_iata', $from))
            ->when($to !== '', fn ($query) => $query->where('arr_iata', $to))
            ->when($airline !== '', fn ($query) => $query->where('airline_iata', $airline));
        $search = fn (string $flightDate) => $filtered()->where('flight_date', $flightDate);

        // Tanpa tanggal pilihan dan jadwal hari ini sudah habis -> tampilkan besok.
        if ($requestedDate === null && ! $search($date)->exists()) {
            $date = now('Asia/Jakarta')->addDay()->toDateString();
        }

        $flights = $search($date)
            ->orderBy($sort === 'price' ? 'harga_mulai' : 'departure_at')
            ->paginate(15)
            ->withQueryString();

        return view('flights.index', [
            'flights' => $flights,
            'nextDate' => $flights->isEmpty() ? $filtered()->where('flight_date', '>', $date)->min('flight_date') : null,
            'airports' => Airport::query()
                ->whereNotNull('iata_code')
                ->orderBy('iso_country')
                ->orderBy('municipality')
                ->get(['iata_code', 'name', 'municipality', 'iso_country']),
            'departureCounts' => FlightSchedule::query()->bookable()->selectRaw('dep_iata, COUNT(*) AS total')->groupBy('dep_iata')->pluck('total', 'dep_iata'),
            'arrivalCounts' => FlightSchedule::query()->bookable()->selectRaw('arr_iata, COUNT(*) AS total')->groupBy('arr_iata')->pluck('total', 'arr_iata'),
            'airlines' => Airline::query()->active()->orderBy('name')->get(['iata_code', 'name']),
            'filters' => compact('date', 'from', 'to', 'airline', 'sort'),
            'lastSyncedAt' => $from !== '' ? $this->sync->lastSyncedAt($from) : null,
            'isAirLabsReady' => $this->airLabs->isConfigured(),
        ]);
    }

    /** Detail penerbangan + harga tiap kelas kabin dari fungsi fn_harga_tiket. */
    public function show(int $id): View
    {
        $flight = FlightSchedule::query()->findOrFail($id);

        return view('flights.show', [
            'flight' => $flight,
            'classes' => SeatClass::query()->ordered()
                ->select('seat_classes.*')
                ->selectRaw('fn_harga_tiket(?, code) AS price', [$flight->id])
                ->get(),
            'statusHistory' => $this->statusHistory($flight->id),
        ]);
    }

    /**
     * Status terkini untuk polling browser. Data bandara yang sudah basi
     * diperbarui dulu dari AirLabs (dibatasi cache agar kuota aman).
     */
    public function status(Request $request): JsonResponse
    {
        $ids = collect(explode(',', (string) $request->query('ids')))
            ->map(fn (string $id): int => (int) $id)
            ->filter()
            ->unique()
            ->take(60)
            ->values();

        if ($ids->isEmpty()) {
            return response()->json(['data' => []]);
        }

        FlightSchedule::query()
            ->whereIn('id', $ids)
            ->whereIn('status', ['scheduled', 'active'])
            ->whereBetween('departure_at', [now()->subHours(6), now()->addHours(12)])
            ->distinct()
            ->limit(3)
            ->pluck('dep_iata')
            ->each(fn (string $iata) => $this->sync->refreshIfStale($iata));

        $flights = FlightSchedule::query()->whereIn('id', $ids)->get();

        return response()->json([
            'data' => $flights->map->toStatusPayload()->values(),
            'checked_at' => now()->toIso8601String(),
        ]);
    }

    /** @return Collection<int, FlightStatusLog> */
    private function statusHistory(int $flightId)
    {
        try {
            return FlightStatusLog::query()->where('flight_id', $flightId)->latest('recorded_at')->limit(10)->get();
        } catch (Throwable $exception) {
            report($exception);

            return collect();
        }
    }

    private function parseDate(mixed $value): ?string
    {
        try {
            return is_string($value) && $value !== '' ? CarbonImmutable::parse($value)->toDateString() : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function code(mixed $value): string
    {
        return strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', (string) $value), 0, 3));
    }
}