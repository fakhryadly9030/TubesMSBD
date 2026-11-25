<?php

namespace App\Services;

use App\Exceptions\AirLabsException;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\Log\FlightStatusLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Sinkronisasi jadwal AirLabs ke tabel flights.
 * - Data /schedules (real-time, ±10 jam ke depan) disimpan sebagai source "airlabs".
 * - Pola harian penerbangan yang sama diproyeksikan N hari ke depan (source "proyeksi")
 *   supaya bisa dipesan; saat hari itu tiba, sinkronisasi berikutnya menimpanya dengan data real-time.
 * - Perubahan status/delay dicatat ke database log (flight_status_logs).
 */
class FlightSyncService
{
    /** Perkiraan kapasitas kursi berdasarkan tipe pesawat (kode ICAO). */
    private const AIRCRAFT_SEATS = [
        'A319' => 144, 'A320' => 180, 'A20N' => 186, 'A321' => 220, 'A21N' => 236,
        'A332' => 290, 'A333' => 335, 'A339' => 300, 'A359' => 303, 'A35K' => 350, 'A388' => 471,
        'B737' => 148, 'B738' => 189, 'B739' => 215, 'B38M' => 180, 'B39M' => 220,
        'B772' => 300, 'B77W' => 360, 'B788' => 250, 'B789' => 290, 'B78X' => 330,
        'AT72' => 70, 'AT75' => 70, 'AT76' => 72, 'DH8D' => 78, 'E190' => 100, 'CRJX' => 90,
    ];

    private const DEFAULT_SEATS = 180;

    private const STATUS_MAP = [
        'scheduled' => 'scheduled',
        'active' => 'active',
        'en-route' => 'active',
        'landed' => 'landed',
        'cancelled' => 'cancelled',
    ];

    public function __construct(
        private AirLabsClient $client,
        private FlightCancellation $cancellation,
    ) {}

    /**
     * @param  int|null  $pages  jumlah halaman AirLabs (50 penerbangan per halaman, 1 halaman = 1 request)
     * @return array{airport: string, pages: int, total: int|null, fetched: int, saved: int, projected: int, skipped: int, status_changes: int}
     */
    public function syncAirport(string $iata, ?int $pages = null): array
    {
        $iata = strtoupper(trim($iata));
        $airport = Airport::query()->where('iata_code', $iata)->first()
            ?? throw new AirLabsException("Bandara {$iata} tidak ada di tabel airports.");

        $airlines = Airline::query()->active()->pluck('id', 'iata_code');
        $airports = Airport::query()->whereNotNull('iata_code')->get(['airport_id', 'iata_code', 'timezone'])->keyBy('iata_code');

        $response = $this->client->schedules([
            'dep_iata' => $airport->iata_code,
            'airline_iata' => $airlines->keys()->implode(','),
            'limit' => (int) config('services.airlabs.limit', 50),
        ], $pages ?? (int) config('services.airlabs.pages', 2));
        $rows = $response['rows'];

        $result = [
            'airport' => $iata,
            'pages' => $response['pages'],
            'total' => $response['total'],
            'fetched' => count($rows),
            'saved' => 0,
            'projected' => 0,
            'skipped' => 0,
            'status_changes' => 0,
        ];
        $statusChanges = [];

        DB::transaction(function () use ($rows, $airlines, $airports, &$result, &$statusChanges): void {
            foreach ($rows as $row) {
                $attributes = $this->mapRow($row, $airlines, $airports);

                if ($attributes === null) {
                    $result['skipped']++;

                    continue;
                }

                [$flight, $change] = $this->upsert($attributes);
                $result['saved']++;
                $result['projected'] += $this->project($flight);

                if ($change !== null) {
                    $statusChanges[] = $change;
                }
            }
        });

        $result['status_changes'] = count($statusChanges);
        $this->recordStatusChanges($statusChanges);
        $this->cancelBookingsOfCancelledFlights($statusChanges);
        Cache::put($this->cacheKey($iata), now()->toIso8601String(), now()->addDay());
        Cache::put($this->attemptKey($iata), true, now()->addMinutes($this->refreshMinutes()));

        return $result;
    }

    /**
     * Sinkron ulang bila data bandara sudah lebih lama dari AIRLABS_REFRESH_MINUTES.
     * Paling banyak satu percobaan per jendela waktu, jadi aman dipanggil dari halaman web.
     */
    public function refreshIfStale(string $iata): void
    {
        $iata = strtoupper(trim($iata));

        if ($iata === '' || ! $this->client->isConfigured()) {
            return;
        }

        if (! Cache::add($this->attemptKey($iata), true, now()->addMinutes($this->refreshMinutes()))) {
            return;
        }

        try {
            $this->syncAirport($iata);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public function lastSyncedAt(string $iata): ?CarbonImmutable
    {
        $value = Cache::get($this->cacheKey(strtoupper($iata)));

        return $value ? CarbonImmutable::parse($value) : null;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  Collection<string, int>  $airlines
     * @param  Collection<string, Airport>  $airports
     * @return array<string, mixed>|null
     */
    private function mapRow(array $row, Collection $airlines, Collection $airports): ?array
    {
        $airlineIata = strtoupper((string) ($row['airline_iata'] ?? ''));
        $flightNumber = trim((string) ($row['flight_number'] ?? ''));
        $departure = $airports->get(strtoupper((string) ($row['dep_iata'] ?? '')));
        $arrival = $airports->get(strtoupper((string) ($row['arr_iata'] ?? '')));

        // Lewati codeshare (nomor penerbangan pemasaran), maskapai non-ASEAN, dan tujuan di luar data bandara.
        if (filled($row['cs_flight_iata'] ?? null) || ! $airlines->has($airlineIata) || ! $departure || ! $arrival
            || $departure->airport_id === $arrival->airport_id || $flightNumber === '') {
            return null;
        }

        $departureAt = $this->instant($row, 'dep_time', $departure->timezone);
        $arrivalAt = $this->instant($row, 'arr_time', $arrival->timezone);

        if (! $departureAt || ! $arrivalAt || $arrivalAt->lessThanOrEqualTo($departureAt)) {
            return null;
        }

        $estimatedDeparture = $this->instant($row, 'dep_actual', $departure->timezone)
            ?? $this->instant($row, 'dep_estimated', $departure->timezone);
        $delay = $row['dep_delayed'] ?? $row['delayed'] ?? ($estimatedDeparture ? (int) $departureAt->diffInMinutes($estimatedDeparture, false) : 0);

        return [
            'airline_id' => $airlines->get($airlineIata),
            'flight_number' => $flightNumber,
            'flight_iata' => strtoupper((string) ($row['flight_iata'] ?? $airlineIata.$flightNumber)),
            'departure_airport_id' => $departure->airport_id,
            'arrival_airport_id' => $arrival->airport_id,
            'flight_date' => isset($row['dep_time']) ? substr((string) $row['dep_time'], 0, 10) : $departureAt->setTimezone($departure->timezone)->toDateString(),
            'departure_at' => $departureAt,
            'arrival_at' => $arrivalAt,
            'estimated_departure_at' => $estimatedDeparture,
            'estimated_arrival_at' => $this->instant($row, 'arr_actual', $arrival->timezone) ?? $this->instant($row, 'arr_estimated', $arrival->timezone),
            'dep_terminal' => $this->shortText($row['dep_terminal'] ?? null),
            'dep_gate' => $this->shortText($row['dep_gate'] ?? null),
            'arr_terminal' => $this->shortText($row['arr_terminal'] ?? null),
            'aircraft_icao' => $this->shortText($row['aircraft_icao'] ?? null, 6),
            'status' => self::STATUS_MAP[strtolower((string) ($row['status'] ?? 'scheduled'))] ?? 'scheduled',
            'delay_minutes' => max(-999, min(9999, (int) $delay)),
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{0: Flight, 1: array<string, mixed>|null}
     */
    private function upsert(array $attributes): array
    {
        $flight = Flight::query()->firstOrNew([
            'flight_iata' => $attributes['flight_iata'],
            'flight_date' => $attributes['flight_date'],
        ]);

        $previous = $flight->exists ? ['status' => $flight->status, 'delay' => $flight->delay_minutes] : null;

        $flight->fill($attributes + ['source' => 'airlabs', 'last_synced_at' => now()]);

        if (! $flight->exists) {
            $seats = self::AIRCRAFT_SEATS[$attributes['aircraft_icao'] ?? ''] ?? self::DEFAULT_SEATS;
            $flight->base_price = $this->basePrice($attributes['departure_airport_id'], $attributes['arrival_airport_id']);
            $flight->seats_total = $seats;
            $flight->seats_available = $seats;
        }

        $flight->save();

        $change = $previous && ($previous['status'] !== $flight->status || $previous['delay'] !== $flight->delay_minutes)
            ? [
                'flight_id' => $flight->id,
                'flight_iata' => $flight->flight_iata,
                'flight_date' => $flight->flight_date->toDateString(),
                'old_status' => $previous['status'],
                'new_status' => $flight->status,
                'old_delay_minutes' => $previous['delay'],
                'new_delay_minutes' => $flight->delay_minutes,
                'recorded_at' => now(),
            ]
            : null;

        return [$flight, $change];
    }

    /** Membuat jadwal hari-hari berikutnya dari pola harian penerbangan yang sama. */
    private function project(Flight $flight): int
    {
        $days = max(0, (int) config('services.airlabs.projection_days', 7));

        if ($days === 0) {
            return 0;
        }

        $timezone = Airport::query()->whereKey($flight->departure_airport_id)->value('timezone') ?: 'UTC';
        $localDeparture = CarbonImmutable::instance($flight->departure_at)->setTimezone($timezone);
        $durationMinutes = (int) $flight->departure_at->diffInMinutes($flight->arrival_at);

        $dates = collect(range(1, $days))->map(fn (int $day): string => $flight->flight_date->copy()->addDays($day)->toDateString());
        $existing = Flight::query()
            ->where('flight_iata', $flight->flight_iata)
            ->whereIn('flight_date', $dates->all())
            ->pluck('flight_date')
            ->map(fn ($date): string => $date->toDateString())
            ->all();

        $created = 0;

        foreach ($dates as $index => $date) {
            if (in_array($date, $existing, true)) {
                continue;
            }

            $departureAt = $localDeparture->addDays($index + 1)->utc();

            Flight::query()->create([
                'airline_id' => $flight->airline_id,
                'flight_number' => $flight->flight_number,
                'flight_iata' => $flight->flight_iata,
                'departure_airport_id' => $flight->departure_airport_id,
                'arrival_airport_id' => $flight->arrival_airport_id,
                'flight_date' => $date,
                'departure_at' => $departureAt,
                'arrival_at' => $departureAt->addMinutes($durationMinutes),
                'dep_terminal' => $flight->dep_terminal,
                'arr_terminal' => $flight->arr_terminal,
                'aircraft_icao' => $flight->aircraft_icao,
                'status' => 'scheduled',
                'delay_minutes' => 0,
                'base_price' => $flight->base_price,
                'seats_total' => $flight->seats_total,
                'seats_available' => $flight->seats_total,
                'source' => 'proyeksi',
            ]);

            $created++;
        }

        return $created;
    }

    private function basePrice(int $departureAirportId, int $arrivalAirportId): int
    {
        return (int) DB::scalar('SELECT fn_estimasi_harga_dasar(?, ?)', [$departureAirportId, $arrivalAirportId]);
    }

    /** @param  array<string, mixed>  $row */
    private function instant(array $row, string $field, ?string $timezone): ?CarbonImmutable
    {
        try {
            if (filled($row[$field.'_utc'] ?? null)) {
                return CarbonImmutable::parse((string) $row[$field.'_utc'], 'UTC');
            }

            if (filled($row[$field.'_ts'] ?? null)) {
                return CarbonImmutable::createFromTimestampUTC((int) $row[$field.'_ts']);
            }

            if (filled($row[$field] ?? null)) {
                return CarbonImmutable::parse((string) $row[$field], $timezone ?: 'UTC')->utc();
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    private function shortText(mixed $value, int $max = 10): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, $max);
    }

    /** @param  list<array<string, mixed>>  $changes */
    private function recordStatusChanges(array $changes): void
    {
        if ($changes === []) {
            return;
        }

        try {
            FlightStatusLog::query()->insert(array_map(fn (array $change): array => [
                ...$change,
                'recorded_at' => $change['recorded_at']->toIso8601String(),
            ], $changes));
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * Maskapai membatalkan penerbangan (status AirLabs "cancelled"): pesanan aktif ikut dibatalkan
     * dan yang sudah lunas direfund penuh lewat procedure sp_batalkan_penerbangan.
     *
     * @param  list<array<string, mixed>>  $changes
     */
    private function cancelBookingsOfCancelledFlights(array $changes): void
    {
        foreach ($changes as $change) {
            if ($change['new_status'] !== 'cancelled' || $change['old_status'] === 'cancelled') {
                continue;
            }

            $flight = Flight::query()->find($change['flight_id']);

            if ($flight && $flight->bookings()->whereIn('status', ['pending', 'paid'])->exists()) {
                try {
                    $this->cancellation->cancel($flight, 'airlabs');
                } catch (Throwable $exception) {
                    report($exception);
                }
            }
        }
    }

    private function cacheKey(string $iata): string
    {
        return 'airlabs:synced:'.$iata;
    }

    /** Penanda "sudah dicoba" agar halaman web tidak memanggil API berulang dalam satu jendela waktu. */
    private function attemptKey(string $iata): string
    {
        return 'airlabs:attempt:'.$iata;
    }

    private function refreshMinutes(): int
    {
        return max(5, (int) config('services.airlabs.refresh_minutes', 30));
    }
}