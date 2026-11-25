<?php

namespace App\Services\Chatbot;

use App\Models\Airport;
use App\Models\SeatClass;
use App\Models\User;
use App\Models\Views\FlightSchedule;
use App\Services\FlightSyncService;
use App\Support\AirportTimezone;
use App\Support\Format;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * "Otak" penerbangan AeroBot. Menggabungkan:
 * - Fuseki (RDF) untuk mengenali kota/pulau/negara/bandara (PlaceResolver),
 * - PostgreSQL untuk jadwal (view v_jadwal_penerbangan), harga (fn_harga_tiket), jarak (fn_jarak_km),
 * - AirLabs bila jadwal kota asal belum ada (diambil otomatis, dibatasi kuota).
 * Mengembalikan null bila pesan bukan tentang penerbangan, supaya alur chatbot lama tetap berjalan.
 */
class FlightAssistant
{
    private const CONTEXT_KEY = 'chatbot.flight_context';

    private const CONTEXT_TTL_SECONDS = 1800;

    private bool $isEn = false;

    public function __construct(
        private FlightQueryParser $parser,
        private PlaceResolver $places,
        private FlightSyncService $sync,
    ) {}

    /**
     * @return array{reply: string, flights?: list<array<string, string>>, suggestions?: list<string>, links?: list<array{label: string, url: string}>}|null
     */
    public function handle(string $message, bool $isEn, ?User $user = null, ?Session $session = null): ?array
    {
        $this->isEn = $isEn;
        CarbonImmutable::setLocale($isEn ? 'en' : 'id');
        $query = $this->parser->parse($message);
        $context = $this->context($session);
        $isFollowUp = $context !== null && $this->parser->isFollowUp($query, $message);

        // Rute lama sudah lengkap, lalu pengguna menyebut satu kota baru tanpa kata sambung ("penerbangan dari surabaya besok"):
        // anggap pertanyaan baru, jangan tempelkan tujuan/asal lama.
        if ($isFollowUp && ! empty($context['origin']) && ! empty($context['destination'])
            && (($query->origin === null) !== ($query->destination === null))
            && ! $this->parser->startsAsFollowUp($message)) {
            $isFollowUp = false;
        }

        // "tanpa filter": ulangi pencarian terakhir hanya dengan rute & tanggal.
        if ($context !== null && preg_match('/\b(tanpa filter|hapus filter|reset filter|without filters?)\b/iu', $message)) {
            $query = new FlightQuery(origin: $context['origin'], destination: $context['destination'], dateFrom: $context['dateFrom'],
                dateTo: $context['dateTo'], dateLabel: $context['dateLabel'], isFlightRelated: true);
            $context = null;
        }

        if (! $query->isFlightRelated && ! ($isFollowUp && ($query->hasDetail || $query->origin || $query->destination))) {
            return null;
        }

        try {
            return match (true) {
                $query->intent === 'my_bookings' => $this->myBookings($user),
                $query->intent === 'balance' => $this->balance($user),
                $query->intent === 'status' && $query->flightIata !== null => $this->flightStatus($query->flightIata),
                default => $this->searchFlow($query, $context, $isFollowUp, $session),
            };
        } catch (Throwable $exception) {
            report($exception);

            return ['reply' => $this->t(
                'Maaf, data penerbangan sedang tidak bisa diambil. Coba lagi sebentar lagi ya.',
                'Sorry, flight data cannot be loaded right now. Please try again shortly.'
            )];
        }
    }

    /** @param  array<string, mixed>|null  $context */
    private function searchFlow(FlightQuery $query, ?array $context, bool $isFollowUp, ?Session $session): array
    {
        $needsContext = ($query->origin === null && $query->destination === null && ($isFollowUp || $query->hasDetail || in_array($query->intent, ['airlines', 'route_info'], true)))
            || ($isFollowUp && ($query->origin === null || $query->destination === null));

        if ($context !== null && $needsContext) {
            $query->mergeContext($context);
        }

        if ($query->unknownPlace !== null && $query->destination === null) {
            return [
                'reply' => $this->t(
                    "Saya belum mengenali tempat \"{$query->unknownPlace}\". Coba tulis nama kota, nama bandara, atau kode IATA-nya (contoh: Medan, Kualanamu, KNO).",
                    "I don't recognise \"{$query->unknownPlace}\" yet. Try a city, airport name, or IATA code (e.g. Medan, Kualanamu, KNO)."
                ),
                'suggestions' => $this->t(['Tiket Jakarta ke Bali besok', 'Penerbangan termurah ke Medan'], ['Jakarta to Bali tomorrow', 'Cheapest flight to Medan']),
            ];
        }

        if ($query->origin === null && $query->destination === null && ! $query->hasDetail) {
            return $this->askForRoute();
        }

        $this->remember($session, $query);

        if ($query->intent === 'route_info' && $query->origin && $query->destination) {
            return $this->routeInfo($query);
        }

        [$flights, $refreshed] = $this->findWithRefresh($query);

        if ($query->intent === 'airlines') {
            return $this->airlinesOnRoute($query, $flights);
        }

        if ($flights->isEmpty()) {
            // Filter yang membuat hasil kosong tidak dibawa ke pertanyaan berikutnya.
            $this->remember($session, $query->withoutFilters());

            return $this->noFlights($query, $refreshed);
        }

        return match (true) {
            $query->origin !== null && $query->destination !== null => $this->routeResults($query, $flights, $refreshed),
            $query->destination !== null => $this->destinationOverview($query, $flights),
            $query->origin !== null => $this->originOverview($query, $flights, $refreshed),
            default => $this->globalResults($query, $flights),
        };
    }

    // ------------------------------------------------------------------ jawaban

    private function routeResults(FlightQuery $query, Collection $flights, bool $refreshed): array
    {
        $lines = [$this->routeHeader($query, $flights), ''];

        $lines[] = $this->dateText($query).' · '.$flights->count().$this->t(' penerbangan', ' flights')
            .' · '.$this->classText($query).' · '.($query->passengers ?? 1).$this->t(' penumpang', ' passenger(s)');
        $lines[] = $this->t('Kisaran harga: ', 'Price range: ').Format::rupiah($flights->min('price')).' – '.Format::rupiah($flights->max('price'))
            .$this->t(' per orang (rata-rata ', ' per person (average ').Format::rupiah($this->roundPrice($flights->avg('price'))).')';

        if ($query->maxPrice) {
            $lines[] = $this->t('Budget maksimal: ', 'Max budget: ').Format::rupiah($query->maxPrice).$this->t(' per orang', ' per person');
        }

        $lines[] = '';
        $lines[] = $this->t('Rekomendasi:', 'Recommendations:');
        foreach ($this->highlights($flights) as $label => $flight) {
            $lines[] = '- '.$label.': '.$this->flightLine($flight, $query);
        }

        if ($query->dateFrom === null || $query->dateFrom !== $query->dateTo) {
            $calendar = $flights->groupBy(fn ($flight) => $flight->flight_date->toDateString())->map(fn (Collection $day) => $day->min('price'))->sortKeys();

            if ($calendar->count() > 1) {
                $lines[] = '';
                $lines[] = $this->t('Harga termurah per tanggal:', 'Cheapest fare by date:');
                foreach ($calendar->take(7) as $date => $price) {
                    $lines[] = '- '.CarbonImmutable::parse($date)->translatedFormat('D, d M').': '.Format::rupiah($price);
                }
                $bestDate = $calendar->sort()->keys()->first();
                $lines[] = $this->t('Tanggal paling hemat: ', 'Best-value date: ').CarbonImmutable::parse($bestDate)->translatedFormat('l, d F').'.';
            }
        }

        if ($refreshed) {
            $lines[] = '';
            $lines[] = $this->t('Jadwal baru saja diambil dari AirLabs.', 'Schedules were just fetched from AirLabs.');
        }

        $lines[] = '';
        $lines[] = $this->sourceNote();

        return [
            'reply' => implode("\n", $lines),
            'flights' => $this->cards($this->pick($flights, $query), $flights, $query),
            'suggestions' => $this->followUpSuggestions($query),
        ];
    }

    /**
     * Pilihan kartu: diurutkan sesuai permintaan; bila mencari beberapa hari, satu nomor penerbangan cukup sekali.
     *
     * @return Collection<int, FlightSchedule>
     */
    private function pick(Collection $flights, FlightQuery $query, ?string $sort = null, int $limit = 5): Collection
    {
        $sorted = $this->sortFlights($flights, $sort ?? $query->sort ?? 'cheapest');

        if ($query->dateFrom === null || $query->dateFrom !== $query->dateTo) {
            $sorted = $sorted->unique('flight_iata')->values();
        }

        return $sorted->take($limit);
    }

    private function destinationOverview(FlightQuery $query, Collection $flights): array
    {
        $byOrigin = $flights->groupBy('dep_iata')
            ->map(fn (Collection $group) => ['city' => $group->first()->dep_city, 'iata' => $group->first()->dep_iata, 'min' => $group->min('price'), 'count' => $group->count()])
            ->sortBy('min')
            ->take(6);

        $lines = [
            $this->t('Penerbangan ke ', 'Flights to ').$query->destination['label'].' · '.$this->dateText($query).' · '.$this->classText($query),
            '',
            $this->t('Harga termurah dari tiap kota asal:', 'Cheapest fare from each origin:'),
        ];

        foreach ($byOrigin as $origin) {
            $lines[] = '- '.$this->t('dari ', 'from ').$origin['city'].' ('.$origin['iata'].'): '.$this->t('mulai ', 'from ').Format::rupiah($origin['min']).' · '.$origin['count'].$this->t(' penerbangan', ' flights');
        }

        $lines[] = '';
        $lines[] = $this->t('Kamu berangkat dari kota mana? Sebutkan supaya saya carikan rute dan rekomendasinya.', 'Where are you flying from? Tell me and I will find the route and best options.');

        return [
            'reply' => implode("\n", $lines),
            'flights' => $this->cards($this->pick($flights, $query), $flights, $query),
            'suggestions' => $byOrigin->take(3)->map(fn ($origin) => $this->t('Dari ', 'From ').$origin['city'].$this->t(' ke ', ' to ').$this->shortLabel($query->destination))->values()->all(),
        ];
    }

    private function originOverview(FlightQuery $query, Collection $flights, bool $refreshed): array
    {
        $byDestination = $flights->groupBy('arr_iata')
            ->map(fn (Collection $group) => ['city' => $group->first()->arr_city, 'iata' => $group->first()->arr_iata, 'min' => $group->min('price'), 'count' => $group->count()])
            ->sortBy($query->sort === 'priciest' ? fn ($d) => -$d['min'] : 'min')
            ->take(8);

        $lines = [
            $this->t('Tujuan dari ', 'Destinations from ').$query->origin['label'].' · '.$this->dateText($query).' · '.$this->classText($query),
            '',
        ];

        foreach ($byDestination as $destination) {
            $lines[] = '- '.$destination['city'].' ('.$destination['iata'].'): '.$this->t('mulai ', 'from ').Format::rupiah($destination['min']).' · '.$destination['count'].$this->t(' penerbangan', ' flights');
        }

        if ($refreshed) {
            $lines[] = '';
            $lines[] = $this->t('Jadwal baru saja diambil dari AirLabs.', 'Schedules were just fetched from AirLabs.');
        }

        $lines[] = '';
        $lines[] = $this->t('Mau ke mana? Sebutkan kota tujuannya.', 'Where do you want to go? Tell me the destination.');

        return [
            'reply' => implode("\n", $lines),
            'flights' => $this->cards($this->pick($flights, $query), $flights, $query),
            'suggestions' => $byDestination->take(3)->map(fn ($d) => $this->t('Ke ', 'To ').$d['city'])->values()->all(),
        ];
    }

    private function globalResults(FlightQuery $query, Collection $flights): array
    {
        $sorted = $this->pick($flights, $query);
        $lines = [
            $this->t('Penerbangan yang tersedia', 'Available flights').($query->airlineLabel ? ' · '.$query->airlineLabel : '').' · '.$this->dateText($query),
            '',
        ];

        foreach ($sorted as $flight) {
            $lines[] = '- '.$this->flightLine($flight, $query, true);
        }

        $lines[] = '';
        $lines[] = $this->t('Sebutkan kota asal dan tujuan supaya rekomendasinya lebih pas.', 'Tell me the origin and destination for better recommendations.');

        return ['reply' => implode("\n", $lines), 'flights' => $this->cards($sorted, $flights, $query), 'suggestions' => $this->followUpSuggestions($query)];
    }

    private function airlinesOnRoute(FlightQuery $query, Collection $flights): array
    {
        $where = trim(($query->origin ? $this->t('dari ', 'from ').$query->origin['label'].' ' : '').($query->destination ? $this->t('ke ', 'to ').$query->destination['label'] : ''));

        if ($flights->isEmpty()) {
            return ['reply' => $this->t("Belum ada maskapai yang jadwalnya tersimpan {$where} pada ", "No airline schedules stored {$where} for ").$this->dateText($query).'.'];
        }

        $lines = [$this->t('Maskapai ', 'Airlines ').$where.' · '.$this->dateText($query).':', ''];

        foreach ($flights->groupBy('airline_name')->sortBy(fn ($group) => $group->min('price')) as $name => $group) {
            $lines[] = '- '.$name.': '.$group->count().$this->t(' penerbangan, mulai ', ' flights, from ').Format::rupiah($group->min('price'))
                .$this->t(', paling pagi ', ', earliest ').$group->sortBy('departure_at')->first()->departureLocal()->format('H:i');
        }

        return ['reply' => implode("\n", $lines), 'flights' => $this->cards($this->pick($flights, $query, 'cheapest'), $flights, $query), 'suggestions' => $this->followUpSuggestions($query)];
    }

    private function routeInfo(FlightQuery $query): array
    {
        [$flights] = $this->findWithRefresh($query);
        $lines = [$this->routeHeader($query, $flights), ''];

        if ($flights->isNotEmpty()) {
            $lines[] = $this->dateText($query).': '.$flights->count().$this->t(' penerbangan langsung, harga ', ' direct flights, fares ')
                .Format::rupiah($flights->min('price')).' – '.Format::rupiah($flights->max('price')).'.';
        } else {
            $lines[] = $this->t('Belum ada jadwal penerbangan langsung yang tersimpan untuk rute ini.', 'No direct flights are stored for this route yet.');
        }

        $lines[] = '';
        $lines[] = $this->t('Jarak dihitung fungsi fn_jarak_km (haversine) di PostgreSQL dari koordinat bandara.', 'Distance is computed by fn_jarak_km (haversine) in PostgreSQL.');

        return ['reply' => implode("\n", $lines), 'flights' => $this->cards($this->pick($flights, $query, 'cheapest', 3), $flights, $query), 'suggestions' => $this->followUpSuggestions($query)];
    }

    private function noFlights(FlightQuery $query, bool $refreshed): array
    {
        if ($query->origin && $query->destination && ($transit = $this->transitOptions($query))->isNotEmpty()) {
            return $this->transitReply($query, $transit);
        }

        $route = trim(($query->origin ? $this->t('dari ', 'from ').$query->origin['label'].' ' : '').($query->destination ? $this->t('ke ', 'to ').$query->destination['label'] : ''));
        $lines = [$this->t("Belum ada penerbangan {$route} yang bisa dipesan untuk ", "No bookable flights {$route} for ").$this->dateText($query)
            .($query->timeWindow ? ' ('.$this->windowLabel($query->timeWindow[2]).')' : '').($query->maxPrice ? $this->t(' dengan budget ', ' within ').Format::rupiah($query->maxPrice) : '').'.'];

        $suggestions = [];
        $hasFilters = $query->maxPrice || $query->timeWindow || $query->airlineIds;
        $unfiltered = $hasFilters ? $this->find($query->withoutFilters()) : collect();

        // Ada penerbangan di tanggal itu, hanya saja tidak cocok dengan filter: jelaskan yang tersedia.
        if ($unfiltered->isNotEmpty()) {
            $lines[] = $this->t('Tanpa filter itu ada ', 'Without that filter there are ').$unfiltered->count().$this->t(' penerbangan', ' flights')
                .$this->t(', berangkat antara ', ', departing between ').$unfiltered->min(fn (FlightSchedule $f) => $f->departureLocal()->format('H:i'))
                .'–'.$unfiltered->max(fn (FlightSchedule $f) => $f->departureLocal()->format('H:i'))
                .$this->t(' waktu setempat, harga mulai ', ' local time, from ').Format::rupiah($unfiltered->min('price'))
                .' ('.$unfiltered->pluck('airline_name')->unique()->sort()->implode(', ').').';
            $suggestions[] = $this->t('Tanpa filter', 'Without filters');

            return ['reply' => implode("\n", $lines), 'flights' => $this->cards($this->pick($unfiltered, $query->withoutFilters(), null, 3), $unfiltered, $query), 'suggestions' => $suggestions];
        }

        $next = $this->baseQuery($query)->where('flight_date', '>', $this->window($query)[1])->orderBy('departure_at')->first();

        $lastStored = $this->baseQuery($query)->max('flight_date');

        if ($next) {
            $lines[] = $this->t('Jadwal terdekat ada pada ', 'The next available date is ').$next->departureLocal()->translatedFormat('l, d F Y').'.';
            $suggestions[] = $this->t('Tanggal ', 'Date ').$next->departureLocal()->format('d/m');
        } elseif ($lastStored && $lastStored < $this->window($query)[0]) {
            $lines[] = $this->t('Jadwal rute ini baru tersimpan sampai ', 'Stored schedules for this route only go up to ')
                .CarbonImmutable::parse($lastStored)->translatedFormat('l, d F Y')
                .$this->t(' (AirLabs ±10 jam ke depan + proyeksi harian). Coba tanggal yang lebih dekat.', ' (AirLabs ±10 hours ahead + daily projection). Try an earlier date.');
            $suggestions[] = $this->t('Tanggal ', 'Date ').CarbonImmutable::parse($lastStored)->format('d/m');
        } elseif ($refreshed) {
            $lines[] = $this->t('Saya sudah mencoba mengambil jadwal terbaru dari AirLabs, tapi rute ini belum ada (AirLabs hanya memberi ±10 jam ke depan).', 'I already tried fetching new schedules from AirLabs, but this route is not available yet.');
        } else {
            $lines[] = $this->t('Bisa jadi bandara asalnya belum disinkronkan dari AirLabs, atau rutenya memang tidak ada penerbangan langsung.', 'The origin airport may not be synced from AirLabs yet, or there is no direct flight.');
        }

        if ($query->maxPrice || $query->timeWindow || $query->airlineIds) {
            $suggestions[] = $this->t('Tanpa filter', 'Without filters');
        }

        return ['reply' => implode("\n", $lines), 'suggestions' => [...$suggestions, ...$this->t(['Penerbangan termurah minggu depan'], ['Cheapest flights next week'])]];
    }

    private function transitReply(FlightQuery $query, Collection $options): array
    {
        $lines = [
            $this->t('Belum ada penerbangan langsung ', 'No direct flight ').$query->origin['label'].' → '.$query->destination['label'].'. '
                .$this->t('Alternatif dengan 1x transit:', 'Options with 1 stop:'),
            '',
        ];
        $cards = [];

        foreach ($options as $index => $option) {
            [$first, $second] = [$option['first'], $option['second']];
            $lines[] = ($index + 1).'. '.$this->t('Transit di ', 'Via ').$first->arr_city.' ('.$first->arr_iata.')'
                .$this->t(' · total ', ' · total ').Format::rupiah($option['total']).$this->t(' per orang', ' per person');
            $lines[] = '   '.$this->flightLine($first, $query, true);
            $lines[] = '   '.$this->flightLine($second, $query, true);
            $lines[] = '   '.$this->t('Waktu transit ', 'Layover ').$this->duration($option['layover']).$this->t(', total perjalanan ', ', total journey ').$this->duration($option['journey']);
            $cards[] = $this->card($first, $this->t('Transit 1/2', 'Leg 1/2'), $query);
            $cards[] = $this->card($second, $this->t('Transit 2/2', 'Leg 2/2'), $query);
        }

        $lines[] = '';
        $lines[] = $this->t('Pesan dua tiket terpisah untuk masing-masing penerbangan.', 'Book the two flights as separate tickets.');

        return ['reply' => implode("\n", $lines), 'flights' => array_slice($cards, 0, 6), 'suggestions' => $this->followUpSuggestions($query)];
    }

    private function flightStatus(string $flightIata): array
    {
        $flight = FlightSchedule::query()->where('flight_iata', $flightIata)->where('departure_at', '>=', now()->subHours(12))->orderBy('departure_at')->first()
            ?? FlightSchedule::query()->where('flight_iata', $flightIata)->orderByDesc('departure_at')->first();

        if (! $flight) {
            return ['reply' => $this->t("Penerbangan {$flightIata} belum ada di data AeroFind.", "Flight {$flightIata} is not in AeroFind data yet.")];
        }

        if ($flight->departure_at->between(now()->subHours(6), now()->addHours(12))) {
            $this->sync->refreshIfStale($flight->dep_iata);
            $flight = FlightSchedule::query()->find($flight->id) ?? $flight;
        }

        $lines = [
            $flight->airline_name.' '.$flight->flight_iata.' · '.$flight->departureLocal()->translatedFormat('l, d F Y'),
            $flight->dep_city.' ('.$flight->dep_iata.') '.$flight->departureLocal()->format('H:i').' '.$flight->depTzLabel()
                .' → '.$flight->arr_city.' ('.$flight->arr_iata.') '.$flight->arrivalLocal()->format('H:i').' '.$flight->arrTzLabel(),
            $this->t('Status: ', 'Status: ').$flight->statusLabel()
                .($flight->estimatedDepartureLocal() && $flight->delay_minutes > 0 ? $this->t(' (perkiraan berangkat ', ' (estimated departure ').$flight->estimatedDepartureLocal()->format('H:i').')' : ''),
        ];

        if ($flight->dep_terminal || $flight->dep_gate) {
            $lines[] = 'Terminal '.($flight->dep_terminal ?: '-').' · Gate '.($flight->dep_gate ?: '-');
        }

        $lines[] = $flight->isRealtime()
            ? $this->t('Data real-time AirLabs', 'Real-time AirLabs data').($flight->last_synced_at ? $this->t(', sinkron terakhir ', ', last synced ').$flight->last_synced_at->setTimezone('Asia/Jakarta')->format('H:i').' WIB.' : '.')
            : $this->t('Jadwal reguler (proyeksi), status real-time muncul saat hari keberangkatan.', 'Regular schedule (projected); live status appears on the day of departure.');

        return ['reply' => implode("\n", $lines), 'flights' => $flight->bisa_dipesan ? [$this->card($flight, $this->t('Bisa dipesan', 'Bookable'), new FlightQuery)] : []];
    }

    private function myBookings(?User $user): array
    {
        if (! $user) {
            return ['reply' => $this->t('Masuk dulu ya supaya saya bisa melihat pesanan kamu.', 'Please sign in so I can see your bookings.'), 'links' => [['label' => $this->t('Masuk', 'Sign in'), 'url' => route('login')]]];
        }

        $bookings = $user->bookings()->with('schedule')->latest('id')->limit(3)->get();

        if ($bookings->isEmpty()) {
            return ['reply' => $this->t('Kamu belum punya pesanan. Mau saya carikan tiket?', 'You have no bookings yet. Want me to find a flight?'), 'suggestions' => $this->t(['Tiket termurah besok'], ['Cheapest flight tomorrow'])];
        }

        $lines = [$this->t('Pesanan terakhir kamu:', 'Your latest bookings:')];
        foreach ($bookings as $booking) {
            $lines[] = '- '.$booking->booking_code.' · '.$booking->schedule->dep_iata.' → '.$booking->schedule->arr_iata.' · '
                .$booking->schedule->departureLocal()->translatedFormat('d M H:i').' · '.$booking->statusLabel().' · '.Format::rupiah($booking->total_amount);
        }

        return ['reply' => implode("\n", $lines), 'links' => [['label' => $this->t('Buka Pesanan Saya', 'Open My Bookings'), 'url' => route('booking.index')]]];
    }

    private function balance(?User $user): array
    {
        if (! $user) {
            return ['reply' => $this->t('Masuk dulu ya untuk melihat saldo.', 'Please sign in to see your balance.'), 'links' => [['label' => $this->t('Masuk', 'Sign in'), 'url' => route('login')]]];
        }

        return [
            'reply' => $this->t('Saldo kamu saat ini ', 'Your balance is ').Format::rupiah($user->fresh()->balance).'.',
            'links' => [['label' => $this->t('Isi saldo', 'Top up'), 'url' => route('wallet.index')]],
        ];
    }

    private function askForRoute(): array
    {
        return [
            'reply' => $this->t(
                "Saya bisa bantu cari tiket. Sebutkan kota asal dan tujuan, misalnya:\n- \"Tiket termurah Jakarta ke Bali besok\"\n- \"Penerbangan Surabaya ke Singapura minggu depan, kelas bisnis\"\n- \"Rute Medan ke Batam, berapa lama?\"\n- \"Status GA410\"",
                "I can help you find flights. Tell me the origin and destination, e.g.:\n- \"Cheapest flight Jakarta to Bali tomorrow\"\n- \"Surabaya to Singapore next week, business class\"\n- \"Status GA410\""
            ),
            'suggestions' => $this->t(['Tiket termurah Jakarta ke Bali besok', 'Penerbangan dari Jakarta hari ini'], ['Cheapest Jakarta to Bali tomorrow', 'Flights from Jakarta today']),
        ];
    }

    // ------------------------------------------------------------------ data

    /** @return array{0: Collection<int, FlightSchedule>, 1: bool} */
    private function findWithRefresh(FlightQuery $query): array
    {
        $flights = $this->find($query);

        if ($flights->isNotEmpty() || $query->origin === null) {
            return [$flights, false];
        }

        $hasStoredFlights = FlightSchedule::query()->whereIn('dep_iata', $query->origin['iata'])->where('departure_at', '>', now())->exists();

        if ($hasStoredFlights) {
            return [$flights, false];
        }

        foreach (array_slice($query->origin['iata'], 0, 2) as $iata) {
            $this->sync->refreshIfStale($iata);
        }

        return [$this->find($query), true];
    }

    /** @return Collection<int, FlightSchedule> */
    private function find(FlightQuery $query): Collection
    {
        [$from, $to] = $this->window($query);

        return $this->baseQuery($query)
            ->whereBetween('flight_date', [$from, $to])
            ->orderBy('departure_at')
            ->limit(400)
            ->get()
            ->each(fn (FlightSchedule $flight) => $flight->setAttribute('price', (int) $flight->getAttribute('harga_kelas')))
            ->filter(fn (FlightSchedule $flight): bool => $this->matchesTime($flight, $query) && (! $query->maxPrice || $flight->price <= $query->maxPrice))
            ->values();
    }

    private function baseQuery(FlightQuery $query)
    {
        return FlightSchedule::query()
            ->bookable()
            ->select('*')
            ->selectRaw('fn_harga_tiket(id, ?) AS harga_kelas', [$query->seatClass ?? 'economy'])
            ->when($query->origin, fn ($q) => $q->whereIn('dep_iata', $query->origin['iata']))
            ->when($query->destination, fn ($q) => $q->whereIn('arr_iata', $query->destination['iata']))
            ->when($query->airlineIds !== [], fn ($q) => $q->whereIn('airline_id', $query->airlineIds))
            ->where('seats_available', '>=', $query->passengers ?? 1);
    }

    /** @return Collection<int, array<string, mixed>> */
    private function transitOptions(FlightQuery $query): Collection
    {
        [$from, $to] = $this->window($query);
        $priced = fn ($builder) => $builder->bookable()->select('*')->selectRaw('fn_harga_tiket(id, ?) AS harga_kelas', [$query->seatClass ?? 'economy'])
            ->where('seats_available', '>=', $query->passengers ?? 1)->limit(400)->get()
            ->each(fn ($flight) => $flight->setAttribute('price', (int) $flight->getAttribute('harga_kelas')));

        $firstLegs = $priced(FlightSchedule::query()->whereIn('dep_iata', $query->origin['iata'])->whereBetween('flight_date', [$from, $to]))
            ->filter(fn ($flight) => $this->matchesTime($flight, $query));
        $secondLegs = $priced(FlightSchedule::query()->whereIn('arr_iata', $query->destination['iata'])
            ->whereBetween('flight_date', [$from, CarbonImmutable::parse($to)->addDay()->toDateString()]))->groupBy('dep_iata');

        $options = collect();

        foreach ($firstLegs as $first) {
            foreach ($secondLegs->get($first->arr_iata, collect()) as $second) {
                $layover = (int) $first->arrival_at->diffInMinutes($second->departure_at, false);

                if ($layover >= 60 && $layover <= 480) {
                    $options->push([
                        'first' => $first,
                        'second' => $second,
                        'total' => $first->price + $second->price,
                        'layover' => $layover,
                        'journey' => (int) $first->departure_at->diffInMinutes($second->arrival_at),
                    ]);
                }
            }
        }

        return $options
            ->filter(fn ($option) => ! $query->maxPrice || $option['total'] <= $query->maxPrice)
            ->sortBy($query->sort === 'fastest' ? 'journey' : 'total')
            ->unique(fn ($option) => $option['first']->id)
            ->take(3)
            ->values();
    }

    /** @return array{0: string, 1: string} */
    private function window(FlightQuery $query): array
    {
        $today = CarbonImmutable::now('Asia/Jakarta');

        return [$query->dateFrom ?? $today->toDateString(), $query->dateTo ?? $today->addDays(6)->toDateString()];
    }

    private function matchesTime(FlightSchedule $flight, FlightQuery $query): bool
    {
        if (! $query->timeWindow) {
            return true;
        }

        $hour = (int) $flight->departureLocal()->format('G');

        return $hour >= $query->timeWindow[0] && $hour < $query->timeWindow[1];
    }

    /** @return Collection<int, FlightSchedule> */
    private function sortFlights(Collection $flights, string $sort): Collection
    {
        $sorted = match ($sort) {
            'priciest' => $flights->sortByDesc('price'),
            'fastest' => $flights->sortBy('duration_minutes'),
            'earliest' => $flights->sortBy(fn ($flight) => $flight->departure_at->timestamp),
            'latest' => $flights->sortByDesc(fn ($flight) => $flight->departure_at->timestamp),
            default => $flights->sortBy(fn ($flight) => [$flight->price, $flight->departure_at->timestamp]),
        };

        return $sorted->values();
    }

    /** @return array<string, FlightSchedule> */
    private function highlights(Collection $flights): array
    {
        $result = [$this->t('Termurah', 'Cheapest') => $flights->sortBy('price')->first()];

        if ($flights->count() > 1 && $flights->max('price') > $flights->min('price')) {
            $result[$this->t('Termahal', 'Most expensive')] = $flights->sortByDesc('price')->first();
        }

        $shown = array_map(fn (FlightSchedule $flight): int => $flight->id, $result);
        $extra = [
            $this->t('Tercepat', 'Fastest') => $flights->sortBy('duration_minutes')->first(),
            $this->t('Paling pagi', 'Earliest') => $flights->sortBy(fn ($flight) => $flight->departure_at->timestamp)->first(),
        ];

        foreach ($extra as $label => $flight) {
            if (! in_array($flight->id, $shown, true)) {
                $result[$label] = $flight;
                $shown[] = $flight->id;
            }
        }

        return $result;
    }

    private function routeHeader(FlightQuery $query, Collection $flights): string
    {
        $from = Airport::query()->where('iata_code', $query->origin['iata'][0])->first();
        $to = Airport::query()->where('iata_code', $query->destination['iata'][0])->first();
        $header = $this->t('Rute ', 'Route ').$query->origin['label'].' → '.$query->destination['label'];

        if (! $from || ! $to) {
            return $header;
        }

        $km = (float) DB::scalar('SELECT fn_jarak_km(?, ?, ?, ?)', [$from->latitude_deg, $from->longitude_deg, $to->latitude_deg, $to->longitude_deg]);
        $minutes = $flights->isNotEmpty() ? (int) $flights->median('duration_minutes') : (int) round($km / 750 * 60 + 25);
        $offset = (int) ((now($to->timezone)->utcOffset() - now($from->timezone)->utcOffset()) / 60);
        $timezone = AirportTimezone::label($from->timezone).' → '.AirportTimezone::label($to->timezone)
            .($offset !== 0 ? ' ('.($offset > 0 ? '+' : '').$offset.$this->t(' jam)', ' h)') : $this->t(' (waktu sama)', ' (same time)'));
        $airlines = $flights->pluck('airline_name')->unique()->sort()->values();

        return $header."\n"
            .$this->t('Jarak ±', 'Distance ±').number_format($km, 0, ',', '.').' km · '.$this->t('terbang ±', 'flight time ±').$this->duration($minutes).' · '.$timezone
            .($airlines->isNotEmpty() ? "\n".$this->t('Maskapai: ', 'Airlines: ').$airlines->implode(', ') : '');
    }

    private function flightLine(FlightSchedule $flight, FlightQuery $query, bool $withRoute = false): string
    {
        $passengers = $query->passengers ?? 1;

        return $flight->airline_name.' '.$flight->flight_iata
            .($withRoute ? ' · '.$flight->dep_iata.' → '.$flight->arr_iata : '')
            .' · '.$flight->departureLocal()->translatedFormat('D d M').' '.$flight->departureLocal()->format('H:i').' '.$flight->depTzLabel()
            .' → '.$flight->arrivalLocal()->format('H:i').' '.$flight->arrTzLabel()
            .' · '.Format::rupiah($flight->price)
            .($passengers > 1 ? ' ('.Format::rupiah($flight->price * $passengers).' '.$this->t('untuk ', 'for ').$passengers.')' : '');
    }

    /** @return list<array<string, string>> */
    private function cards(Collection $selection, Collection $all, FlightQuery $query): array
    {
        $tags = [];

        if ($all->count() > 1) {
            $tags[$all->sortBy('price')->first()->id] = $this->t('Termurah', 'Cheapest');

            if ($all->max('price') > $all->min('price')) {
                $tags[$all->sortByDesc('price')->first()->id] ??= $this->t('Termahal', 'Priciest');
            }

            $tags[$all->sortBy('duration_minutes')->first()->id] ??= $this->t('Tercepat', 'Fastest');
        }

        return $selection->map(fn (FlightSchedule $flight): array => $this->card($flight, $tags[$flight->id] ?? '', $query))->values()->all();
    }

    /** @return array<string, string> */
    private function card(FlightSchedule $flight, string $tag, FlightQuery $query): array
    {
        $price = (int) ($flight->price ?? $flight->harga_mulai);
        $params = ['id' => $flight->id];

        return [
            'title' => $flight->airline_name.' · '.$flight->flight_iata,
            'route' => $flight->dep_iata.' '.$flight->departureLocal()->format('H:i').' → '.$flight->arr_iata.' '.$flight->arrivalLocal()->format('H:i'),
            'date' => $flight->departureLocal()->translatedFormat('D, d M Y').' · '.$this->duration($flight->duration_minutes),
            'price' => Format::rupiah($price).($query->seatClass && $query->seatClass !== 'economy' ? ' · '.$this->classText($query) : ''),
            'tag' => $tag,
            'logo' => (string) $flight->airline_logo,
            'url' => route('flights.show', $params),
        ];
    }

    /** @return list<string> */
    private function followUpSuggestions(FlightQuery $query): array
    {
        $suggestions = [];

        if ($query->sort !== 'cheapest') {
            $suggestions[] = $this->t('Yang termurah', 'Cheapest one');
        }
        if (! str_starts_with((string) $query->dateLabel, 'besok')) {
            $suggestions[] = $this->t('Kalau besok?', 'What about tomorrow?');
        }
        if ($query->seatClass !== 'business') {
            $suggestions[] = $this->t('Kelas bisnis', 'Business class');
        }
        if ($query->timeWindow === null) {
            $suggestions[] = $this->t('Yang pagi', 'Morning flights');
        }
        if ($query->origin && $query->destination && $query->intent !== 'airlines') {
            $suggestions[] = $this->t('Maskapai apa saja?', 'Which airlines?');
        }

        return array_slice($suggestions, 0, 4);
    }

    private function dateText(FlightQuery $query): string
    {
        if ($query->dateLabel) {
            return ucfirst($query->dateLabel);
        }

        return $this->t('7 hari ke depan', 'next 7 days');
    }

    private function classText(FlightQuery $query): string
    {
        $label = SeatClass::query()->find($query->seatClass ?? 'economy')?->label ?? 'Ekonomi';

        return $this->t('kelas ', 'class ').$label;
    }

    private function shortLabel(array $place): string
    {
        return (string) preg_replace('/\s*\(.*\)$/', '', $place['label']);
    }

    private function sourceNote(): string
    {
        $source = $this->places->source() === 'fuseki' ? 'Fuseki (RDF)' : $this->t('database bandara', 'airport database');

        return $this->t(
            "Kota dikenali dari {$source}; jadwal dari AirLabs dan harga dihitung fungsi fn_harga_tiket di PostgreSQL.",
            "Places recognised via {$source}; schedules from AirLabs, fares computed by fn_harga_tiket in PostgreSQL."
        );
    }

    private function duration(int|float|null $minutes): string
    {
        $minutes = max(0, (int) $minutes);

        return intdiv($minutes, 60).($this->isEn ? 'h ' : 'j ').str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT).'m';
    }

    private function roundPrice(float|int|null $price): int
    {
        return (int) (round(((float) $price) / 1000) * 1000);
    }

    // ------------------------------------------------------------------ konteks percakapan

    /** @return array<string, mixed>|null */
    private function context(?Session $session): ?array
    {
        $context = $session?->get(self::CONTEXT_KEY);

        return is_array($context) && (now()->timestamp - ($context['at'] ?? 0)) < self::CONTEXT_TTL_SECONDS ? $context : null;
    }

    private function windowLabel(string $label): string
    {
        return $this->isEn
            ? ['dini hari' => 'early morning', 'pagi' => 'morning', 'siang' => 'midday', 'sore' => 'afternoon', 'malam' => 'evening'][$label] ?? $label
            : $label;
    }

    private function remember(?Session $session, FlightQuery $query): void
    {
        if ($session && ($query->origin || $query->destination)) {
            $session->put(self::CONTEXT_KEY, $query->toContext());
        }
    }

    /**
     * Teks dua bahasa; bila $id berupa array, $en juga array.
     *
     * @template T of string|array
     *
     * @param  T  $id
     * @param  T  $en
     * @return T
     */
    private function t(string|array $id, string|array $en): string|array
    {
        return $this->isEn ? $en : $id;
    }
}