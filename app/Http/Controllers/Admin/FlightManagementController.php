<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ManualFlightRequest;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Flight;
use App\Services\ActivityLogger;
use App\Services\FlightCancellation;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Jadwal penerbangan manual (source = "manual"): cadangan bila AirLabs tidak bisa
 * dipakai, misalnya saat demo tanpa internet. Aturan database (CHECK, UNIQUE, FK,
 * trigger kursi) tetap berlaku sama seperti jadwal dari AirLabs.
 */
class FlightManagementController extends Controller
{
    public function __construct(
        private ActivityLogger $activity,
        private FlightCancellation $cancellation,
    ) {}

    public function create(): View
    {
        return view('admin.flight-form', $this->formData(new Flight([
            'status' => 'scheduled',
            'seats_total' => 180,
            'flight_date' => now('Asia/Jakarta')->addDay()->toDateString(),
        ])));
    }

    public function store(ManualFlightRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $airline = Airline::query()->findOrFail($data['airline_id']);
        $created = [];
        $skipped = [];

        DB::transaction(function () use ($data, $airline, &$created, &$skipped): void {
            for ($day = 0; $day < (int) $data['repeat_days']; $day++) {
                $date = CarbonImmutable::parse($data['flight_date'])->addDays($day)->toDateString();
                $attributes = $this->attributes($data, $airline, $date);

                if (Flight::query()->where('flight_iata', $attributes['flight_iata'])->where('flight_date', $date)->exists()) {
                    $skipped[] = $date;

                    continue;
                }

                $created[] = Flight::query()->create($attributes + [
                    'seats_available' => $attributes['seats_total'],
                    'source' => 'manual',
                ]);
            }
        });

        if ($created === []) {
            return back()->withInput()->withErrors(['flight_number' => 'Semua tanggal yang dipilih sudah punya penerbangan '.$airline->iata_code.$data['flight_number'].'.']);
        }

        $this->activity->log('admin.flight.created', $created[0], ['count' => count($created), 'flight_iata' => $created[0]->flight_iata]);

        $message = count($created).' jadwal '.$created[0]->flight_iata.' ditambahkan.';
        if ($skipped !== []) {
            $message .= ' Dilewati karena sudah ada: '.implode(', ', $skipped).'.';
        }

        return redirect()->route('admin.flights', ['source' => 'manual'])->with('success', $message);
    }

    public function edit(Flight $flight): View
    {
        abort_unless($flight->source === 'manual', 403, 'Hanya jadwal manual yang bisa diubah. Jadwal AirLabs diperbarui lewat sinkronisasi.');

        return view('admin.flight-form', $this->formData($flight));
    }

    public function update(ManualFlightRequest $request, Flight $flight): RedirectResponse
    {
        abort_unless($flight->source === 'manual', 403);

        $data = $request->validated();
        $airline = Airline::query()->findOrFail($data['airline_id']);
        $attributes = $this->attributes($data, $airline, $data['flight_date']);
        $sold = $flight->seats_total - $flight->seats_available;

        if ($attributes['seats_total'] < $sold) {
            return back()->withInput()->withErrors(['seats_total' => "Sudah ada {$sold} kursi terjual/ditahan, jumlah kursi tidak boleh kurang dari itu."]);
        }

        $duplicate = Flight::query()
            ->where('flight_iata', $attributes['flight_iata'])
            ->where('flight_date', $attributes['flight_date'])
            ->whereKeyNot($flight->id)
            ->exists();

        if ($duplicate) {
            return back()->withInput()->withErrors(['flight_number' => 'Sudah ada penerbangan '.$attributes['flight_iata'].' pada tanggal itu.']);
        }

        if ($flight->bookings()->exists() && ($flight->departure_airport_id !== $attributes['departure_airport_id'] || $flight->arrival_airport_id !== $attributes['arrival_airport_id'])) {
            return back()->withInput()->withErrors(['departure_iata' => 'Rute tidak bisa diubah karena penerbangan ini sudah punya pesanan.']);
        }

        $isCancelling = $flight->status !== 'cancelled' && $attributes['status'] === 'cancelled';

        $flight->update(array_merge($attributes, [
            'status' => $isCancelling ? $flight->status : $attributes['status'],
            'seats_available' => $attributes['seats_total'] - $sold,
        ]));
        $this->activity->log('admin.flight.updated', $flight, ['flight_iata' => $flight->flight_iata]);

        $message = "Jadwal {$flight->flight_iata} tanggal {$flight->flight_date->format('d M Y')} diperbarui.";

        if ($isCancelling) {
            $refunded = $this->cancellation->cancel($flight);
            $message .= " Penerbangan dibatalkan; {$refunded} pesanan lunas direfund penuh ke saldo.";
        }

        return redirect()->route('admin.flights', ['source' => 'manual'])->with('success', $message);
    }

    public function destroy(Flight $flight): RedirectResponse
    {
        abort_unless($flight->source === 'manual', 403);

        try {
            // Transaksi sendiri (savepoint) supaya kegagalan FK tidak membatalkan transaksi luar.
            DB::transaction(fn () => $flight->delete());
        } catch (QueryException $exception) {
            // 23503 = foreign_key_violation: masih ada pesanan yang merujuk penerbangan ini.
            if (($exception->errorInfo[0] ?? null) === '23503') {
                return back()->withErrors(['flight' => "Jadwal {$flight->flight_iata} tidak bisa dihapus karena sudah punya pesanan. Ubah statusnya menjadi Dibatalkan saja."]);
            }

            throw $exception;
        }

        $this->activity->log('admin.flight.deleted', null, ['flight_iata' => $flight->flight_iata, 'flight_date' => $flight->flight_date->toDateString()]);

        return back()->with('success', "Jadwal {$flight->flight_iata} dihapus.");
    }

    /**
     * Jam yang diisi admin adalah jam lokal di masing-masing bandara.
     * Bila jam tiba (diubah ke UTC) tidak lebih besar dari jam berangkat, dianggap tiba keesokan harinya.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data, Airline $airline, string $date): array
    {
        $departure = Airport::query()->where('iata_code', strtoupper($data['departure_iata']))->firstOrFail();
        $arrival = Airport::query()->where('iata_code', strtoupper($data['arrival_iata']))->firstOrFail();

        $departureAt = CarbonImmutable::parse("{$date} {$data['departure_time']}", $departure->timezone)->utc();
        $arrivalAt = CarbonImmutable::parse("{$date} {$data['arrival_time']}", $arrival->timezone)->utc();

        while ($arrivalAt->lessThanOrEqualTo($departureAt)) {
            $arrivalAt = $arrivalAt->addDay();
        }

        $basePrice = $data['base_price']
            ?? (int) DB::scalar('SELECT fn_estimasi_harga_dasar(?, ?)', [$departure->airport_id, $arrival->airport_id]);

        return [
            'airline_id' => $airline->id,
            'flight_number' => strtoupper($data['flight_number']),
            'flight_iata' => $airline->iata_code.strtoupper($data['flight_number']),
            'departure_airport_id' => $departure->airport_id,
            'arrival_airport_id' => $arrival->airport_id,
            'flight_date' => $date,
            'departure_at' => $departureAt,
            'arrival_at' => $arrivalAt,
            'aircraft_icao' => filled($data['aircraft_icao'] ?? null) ? strtoupper($data['aircraft_icao']) : null,
            'status' => $data['status'],
            'delay_minutes' => 0,
            'base_price' => (int) $basePrice,
            'seats_total' => (int) $data['seats_total'],
        ];
    }

    /** @return array<string, mixed> */
    private function formData(Flight $flight): array
    {
        $departure = $flight->departure_airport_id ? Airport::query()->find($flight->departure_airport_id) : null;
        $arrival = $flight->arrival_airport_id ? Airport::query()->find($flight->arrival_airport_id) : null;

        return [
            'flight' => $flight,
            'values' => [
                'airline_id' => $flight->airline_id,
                'flight_number' => $flight->flight_number,
                'departure_iata' => $departure?->iata_code,
                'arrival_iata' => $arrival?->iata_code,
                'flight_date' => $flight->flight_date?->toDateString(),
                'departure_time' => $departure ? $flight->departure_at?->setTimezone($departure->timezone)->format('H:i') : '08:00',
                'arrival_time' => $arrival ? $flight->arrival_at?->setTimezone($arrival->timezone)->format('H:i') : '10:00',
                'aircraft_icao' => $flight->aircraft_icao,
                'seats_total' => $flight->seats_total,
                'base_price' => $flight->exists ? $flight->base_price : null,
                'status' => $flight->status,
            ],
            'airlines' => Airline::query()->active()->orderBy('name')->get(['id', 'iata_code', 'name']),
            'airports' => Airport::query()->whereNotNull('iata_code')->orderBy('iso_country')->orderBy('municipality')->get(['iata_code', 'name', 'municipality', 'iso_country', 'timezone']),
        ];
    }
}