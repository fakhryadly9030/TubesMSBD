<?php

namespace App\Services\Chatbot;

use App\Models\Airline;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * Memahami pertanyaan penerbangan dalam bahasa sehari-hari (Indonesia/Inggris):
 * rute "dari X ke Y", tanggal (besok, lusa, Jumat, 28 Nov), waktu (pagi/malam),
 * urutan (termurah, termahal, tercepat), kelas kabin, jumlah penumpang, budget,
 * maskapai, nomor penerbangan, serta pertanyaan pesanan/saldo.
 */
class FlightQueryParser
{
    private const FLIGHT_WORDS = [
        'tiket', 'ticket', 'penerbangan', 'pesawat', 'terbang', 'flight', 'flights', 'jadwal', 'schedule', 'harga', 'tarif',
        'ongkos', 'biaya', 'price', 'fare', 'murah', 'mahal', 'termurah', 'termahal', 'cheap', 'cheapest', 'expensive', 'rute',
        'route', 'maskapai', 'airline', 'airlines', 'berangkat', 'keberangkatan', 'depart', 'pergi', 'pulang', 'mudik', 'liburan',
        'booking', 'transit', 'langsung', 'direct', 'tercepat', 'fastest',
    ];

    private const MONTHS = [
        'jan' => 1, 'januari' => 1, 'january' => 1, 'feb' => 2, 'februari' => 2, 'february' => 2, 'mar' => 3, 'maret' => 3, 'march' => 3,
        'apr' => 4, 'april' => 4, 'mei' => 5, 'may' => 5, 'jun' => 6, 'juni' => 6, 'june' => 6, 'jul' => 7, 'juli' => 7, 'july' => 7,
        'agu' => 8, 'agt' => 8, 'agustus' => 8, 'aug' => 8, 'august' => 8, 'sep' => 9, 'sept' => 9, 'september' => 9,
        'okt' => 10, 'oktober' => 10, 'oct' => 10, 'october' => 10, 'nov' => 11, 'november' => 11, 'des' => 12, 'desember' => 12,
        'dec' => 12, 'december' => 12,
    ];

    private const DAYS = [
        'senin' => 1, 'monday' => 1, 'selasa' => 2, 'tuesday' => 2, 'rabu' => 3, 'wednesday' => 3, 'kamis' => 4, 'thursday' => 4,
        'jumat' => 5, 'friday' => 5, 'sabtu' => 6, 'saturday' => 6, 'minggu' => 7, 'sunday' => 7,
    ];

    public function __construct(private PlaceResolver $places) {}

    public function parse(string $message): FlightQuery
    {
        $raw = trim($message);
        $text = $this->normalize($raw);
        $query = new FlightQuery;

        $this->parsePlaces($query, $text, $raw);
        $this->parseDates($query, $text);
        $this->parsePreferences($query, $text);
        $this->parseAirlines($query, $text);
        $this->parseFlightNumber($query, $raw, $text);
        $this->parseIntent($query, $text);

        $hasFlightWord = $this->containsAny($text, self::FLIGHT_WORDS);
        $query->hasDetail = $query->dateFrom !== null || $query->sort !== null || $query->timeWindow !== null
            || $query->seatClass !== null || $query->passengers !== null || $query->maxPrice !== null || $query->airlineIds !== [];

        $query->isFlightRelated = $hasFlightWord
            || ($query->origin !== null && $query->destination !== null)
            || in_array($query->intent, ['status', 'my_bookings', 'balance'], true);

        return $query;
    }

    /** Pesan lanjutan yang hanya berisi preferensi, contoh "yang termurah?" atau "kalau lusa?". */
    public function isFollowUp(FlightQuery $query, string $message): bool
    {
        $text = $this->normalize($message);

        if ($this->containsAny($text, ['terdekat', 'dekat', 'deket', 'profil', 'profile', 'informasi', 'nearest', 'near', 'pulau', 'island'])) {
            return false;
        }

        return $query->hasDetail || $this->startsAsFollowUp($message);
    }

    /** Kalimat yang jelas menyambung pertanyaan sebelumnya: "kalau ...", "dari ...", "yang ...". */
    public function startsAsFollowUp(string $message): bool
    {
        return preg_match('/^(kalau|klo|kalo|gimana|bagaimana|terus|trus|lalu|how about|what about|and|ke|dari|to|from|yang|yg)\b/u', $this->normalize($message)) === 1;
    }

    private function parsePlaces(FlightQuery $query, string $text, string $raw): void
    {
        // Pola kode bandara: "CGK-DPS", "CGK ke DPS".
        if (preg_match('/\b([A-Z]{3})\s*(?:-|–|>|->|ke|to)\s*([A-Z]{3})\b/', $raw, $codes)) {
            $query->origin = $this->places->resolvePrefix(strtolower($codes[1]));
            $query->destination = $this->places->resolvePrefix(strtolower($codes[2]));
        }

        if (preg_match('/\b([a-z]{3})\s*-\s*([a-z]{3})\b/u', $text, $codes) && $query->origin === null) {
            $query->origin = $this->places->resolvePrefix($codes[1]);
            $query->destination = $query->origin ? $this->places->resolvePrefix($codes[2]) : null;
        }

        $originSpans = $this->spansAfter($text, ['dari', 'from', 'asal']);
        $destinationSpans = $this->spansAfter($text, ['ke', 'menuju', 'tujuan', 'to', 'arah']);

        foreach ($originSpans as $span) {
            $query->origin ??= $this->places->resolvePrefix($span);
        }

        foreach ($destinationSpans as $span) {
            $query->destination ??= $this->places->resolvePrefix($span);
        }

        $firstDestination = $destinationSpans[0] ?? null;
        if ($query->destination === null && $firstDestination !== null && preg_match('/^\p{L}/u', $firstDestination)
            && preg_match('/\b(ke|menuju|tujuan)\b/u', $text) && $this->isRouteQuestion($text)) {
            $query->unknownPlace = $this->firstWords($firstDestination, 2);
        }

        // "tiket jakarta ke bali": asal ditulis sebelum kata "ke" tanpa "dari".
        if ($query->origin === null && $destinationSpans !== [] && preg_match('/^(.*?)\b(?:ke|menuju|to)\b/u', $text, $before)) {
            $query->origin = $this->places->resolveSuffix(trim($before[1]));
        }

        if ($query->origin !== null || $query->destination !== null) {
            return;
        }

        // Tanpa kata penghubung: dua tempat = asal & tujuan, satu tempat = tujuan (kecuali kalimat keberangkatan).
        $found = $this->places->findAll($text, $raw);

        if (count($found) >= 2) {
            [$query->origin, $query->destination] = [$found[0], $found[1]];
        } elseif (count($found) === 1) {
            if ($this->containsAny($text, ['berangkat', 'keberangkatan', 'departure', 'departures'])) {
                $query->origin = $found[0];
            } else {
                $query->destination = $found[0];
            }
        }
    }

    private function parseDates(FlightQuery $query, string $text): void
    {
        $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
        $set = function (CarbonImmutable $from, ?CarbonImmutable $to, string $label) use ($query): void {
            $query->dateFrom = $from->toDateString();
            $query->dateTo = ($to ?? $from)->toDateString();
            $query->dateLabel = $label;
        };

        if (preg_match('/\b(\d{4})-(\d{2})-(\d{2})\b/', $text, $m)) {
            $date = CarbonImmutable::create((int) $m[1], (int) $m[2], (int) $m[3], 0, 0, 0, 'Asia/Jakarta');
            $set($date, null, $date->translatedFormat('l, d F Y'));

            return;
        }

        if (preg_match('/\b(\d{1,2})\s*[\/-]\s*(\d{1,2})(?:\s*[\/-]\s*(\d{2,4}))?\b/', $text, $m) && (int) $m[2] <= 12) {
            $year = isset($m[3]) ? (int) (strlen($m[3]) === 2 ? '20'.$m[3] : $m[3]) : $today->year;
            if ($date = $this->safeDate($year, (int) $m[2], (int) $m[1], isset($m[3]), $today)) {
                $set($date, null, $date->translatedFormat('l, d F Y'));

                return;
            }
        }

        $monthPattern = implode('|', array_keys(self::MONTHS));
        if (preg_match('/\b(\d{1,2})\s+('.$monthPattern.')\b(?:\s+(\d{4}))?/u', $text, $m)) {
            if ($date = $this->safeDate(isset($m[3]) ? (int) $m[3] : $today->year, self::MONTHS[$m[2]], (int) $m[1], isset($m[3]), $today)) {
                $set($date, null, $date->translatedFormat('l, d F Y'));

                return;
            }
        }

        if (preg_match('/\b(?:tanggal|tgl|tg|date)\s*(\d{1,2})\b/u', $text, $m)) {
            if ($date = $this->safeDate($today->year, $today->month, (int) $m[1], false, $today, 'month')) {
                $set($date, null, $date->translatedFormat('l, d F Y'));

                return;
            }
        }

        $relative = [
            '/\b(hari ini|today|malam ini|nanti malam|tonight)\b/u' => [0, 'hari ini'],
            '/\b(besok lusa|lusa|day after tomorrow)\b/u' => [2, 'lusa'],
            '/\b(besok|bsk|tomorrow)\b/u' => [1, 'besok'],
        ];

        foreach ($relative as $pattern => [$days, $label]) {
            if (preg_match($pattern, $text)) {
                $date = $today->addDays($days);
                $set($date, null, $label.' ('.$date->translatedFormat('l, d F').')');

                return;
            }
        }

        if (preg_match('/\b(minggu depan|pekan depan|next week)\b/u', $text)) {
            $set($today->addDays(7), $today->addDays(13), 'minggu depan');

            return;
        }

        if (preg_match('/\b(akhir pekan|weekend|wiken)\b/u', $text)) {
            $start = in_array($today->dayOfWeekIso, [6, 7], true) ? $today : $today->next(CarbonImmutable::SATURDAY);
            $set($start, $start->dayOfWeekIso === 6 ? $start->addDay() : $start, 'akhir pekan');

            return;
        }

        foreach (self::DAYS as $name => $iso) {
            if ($name === 'minggu' && ! preg_match('/\bhari minggu\b|\bminggu (pagi|siang|sore|malam|ini)\b|\bminggu$/u', $text)) {
                continue;
            }

            if (preg_match('/\b'.$name.'\b/u', $text)) {
                $date = $today->dayOfWeekIso === $iso ? $today : $today->next($iso % 7);
                $set($date, null, $date->translatedFormat('l, d F'));

                return;
            }
        }
    }

    private function parsePreferences(FlightQuery $query, string $text): void
    {
        $query->sort = match (true) {
            $this->containsAny($text, ['termahal', 'paling mahal', 'most expensive', 'harga tertinggi', 'mahal']) && ! $this->containsAny($text, ['murah', 'cheap']) => 'priciest',
            $this->containsAny($text, ['termurah', 'paling murah', 'murah', 'hemat', 'cheap', 'cheapest', 'terjangkau', 'promo', 'harga terendah', 'lowest']) => 'cheapest',
            $this->containsAny($text, ['tercepat', 'paling cepat', 'fastest', 'tersingkat', 'paling singkat', 'shortest']) => 'fastest',
            $this->containsAny($text, ['paling pagi', 'pertama', 'earliest', 'first flight']) => 'earliest',
            $this->containsAny($text, ['paling malam', 'terakhir', 'latest', 'last flight']) => 'latest',
            default => null,
        };

        $query->timeWindow = match (true) {
            $this->containsAny($text, ['dini hari', 'subuh']) => [0, 5, 'dini hari'],
            $this->containsAny($text, ['pagi', 'morning']) && $query->sort !== 'earliest' => [4, 11, 'pagi'],
            $this->containsAny($text, ['siang', 'noon', 'afternoon']) => [11, 15, 'siang'],
            $this->containsAny($text, ['sore']) => [15, 18, 'sore'],
            $this->containsAny($text, ['malam', 'evening', 'night', 'tonight']) && $query->sort !== 'latest' => [18, 24, 'malam'],
            default => null,
        };

        $query->seatClass = match (true) {
            $this->containsAny($text, ['bisnis', 'business']) => 'business',
            $this->containsAny($text, ['premium']) => 'premium',
            $this->containsAny($text, ['ekonomi', 'economy']) => 'economy',
            default => null,
        };

        $groups = ['berdua' => 2, 'bertiga' => 3, 'berempat' => 4, 'berlima' => 5];
        foreach ($groups as $word => $count) {
            if ($this->containsAny($text, [$word])) {
                $query->passengers = $count;
            }
        }

        if (preg_match('/\b(\d{1,2})\s*(orang|org|penumpang|pax|tiket|kursi|seat|seats|people|persons|passengers?)\b/u', $text, $m)) {
            $query->passengers = max(1, min(5, (int) $m[1]));
        }

        if (preg_match('/\b(?:di bawah|dibawah|kurang dari|maks|maksimal|max|budget|bujet|under|below|tidak lebih dari)\s*(?:rp\s*)?([\d.,]+)\s*(jt|juta|rb|ribu|k|m)?\b/u', $text, $m)) {
            $number = (float) str_replace(',', '.', str_replace('.', '', $m[1]));
            $multiplier = match ($m[2] ?? '') {
                'jt', 'juta', 'm' => 1_000_000,
                'rb', 'ribu', 'k' => 1_000,
                default => 1,
            };
            $amount = (int) round($number * $multiplier);
            $query->maxPrice = $amount >= 50_000 ? $amount : null;
        }
    }

    private function parseAirlines(FlightQuery $query, string $text): void
    {
        $matched = [];
        $labels = [];

        foreach ($this->airlineIndex() as $alias => [$ids, $label]) {
            if (preg_match('/\b'.preg_quote($alias, '/').'\b/u', $text)) {
                $matched = [...$matched, ...$ids];
                $labels[] = $label;
                $text = (string) preg_replace('/\b'.preg_quote($alias, '/').'\b/u', ' ', $text);
            }
        }

        if ($matched !== []) {
            $query->airlineIds = array_values(array_unique($matched));
            $query->airlineLabel = implode(', ', array_unique($labels));
        }
    }

    private function parseFlightNumber(FlightQuery $query, string $raw, string $text): void
    {
        if (! preg_match_all('/\b([A-Za-z][A-Za-z0-9]|[0-9][A-Za-z])\s?-?(\d{2,4})\b/', $raw, $matches, PREG_SET_ORDER)) {
            return;
        }

        $codes = Airline::query()->pluck('iata_code')->flip();
        $wordCount = count(preg_split('/\s+/', $text) ?: []);

        foreach ($matches as $match) {
            $airline = strtoupper($match[1]);

            if ($codes->has($airline) && ($wordCount <= 3 || $this->containsAny($text, ['status', 'delay', 'terlambat', 'gate', 'nomor', 'penerbangan', 'flight', 'mendarat', 'landed', 'berangkat', 'posisi', 'jadwal']))) {
                $query->flightIata = $airline.$match[2];

                return;
            }
        }
    }

    private function parseIntent(FlightQuery $query, string $text): void
    {
        $query->intent = match (true) {
            $this->containsAny($text, ['pesanan saya', 'pesananku', 'tiket saya', 'tiketku', 'booking saya', 'bookingan saya', 'my booking', 'my bookings', 'my ticket', 'my tickets', 'riwayat pesanan', 'pesanan aku', 'tiket aku']) => 'my_bookings',
            $this->containsAny($text, ['saldo saya', 'saldoku', 'saldo aku', 'sisa saldo', 'cek saldo', 'my balance', 'berapa saldo']) => 'balance',
            $query->flightIata !== null => 'status',
            $this->containsAny($text, ['maskapai apa', 'maskapai yang', 'maskapai mana', 'which airline', 'what airline', 'airlines fly', 'siapa saja maskapai']) => 'airlines',
            $this->containsAny($text, ['jarak', 'berapa lama', 'durasi', 'lama perjalanan', 'lama terbang', 'how long', 'distance', 'zona waktu', 'beda waktu', 'info rute', 'informasi rute']) => 'route_info',
            default => 'search',
        };
    }

    /**
     * Potongan teks setelah setiap kata penghubung, sampai sebelum kata penghubung berikutnya.
     *
     * @param  list<string>  $markers
     * @return list<string>
     */
    private function spansAfter(string $text, array $markers): array
    {
        $markerPattern = implode('|', array_map(fn ($m) => preg_quote($m, '/'), $markers));
        preg_match_all('/\b(?:'.$markerPattern.')\s+/u', $text, $matches, PREG_OFFSET_CAPTURE);
        $spans = [];

        foreach ($matches[0] as [$marker, $offset]) {
            $rest = substr($text, $offset + strlen($marker));
            $span = (string) preg_replace('/\b(dari|from|ke|menuju|tujuan|to)\b.*$/u', '', $rest);
            $span = trim((string) preg_replace('/^(kota|pulau|bandara|bandar udara|negara|airport|city|island)\s+/u', '', trim($span)));

            if ($span !== '') {
                $spans[] = $span;
            }
        }

        return $spans;
    }

    private function isRouteQuestion(string $text): bool
    {
        return $this->containsAny($text, self::FLIGHT_WORDS);
    }

    private function firstWords(string $text, int $count): string
    {
        return implode(' ', array_slice(preg_split('/\s+/', $text) ?: [], 0, $count));
    }

    /** @param  string  $rollover  "month" (hanya tanggal disebut) atau "year" (tanggal + bulan disebut) */
    private function safeDate(int $year, int $month, int $day, bool $yearGiven, CarbonImmutable $today, string $rollover = 'year'): ?CarbonImmutable
    {
        if (! checkdate($month, $day, $year)) {
            return null;
        }

        $date = CarbonImmutable::create($year, $month, $day, 0, 0, 0, 'Asia/Jakarta');

        if ($date->lessThan($today) && ! $yearGiven) {
            $date = $rollover === 'month' ? $date->addMonthNoOverflow() : $date->addYear();
        }

        return $date->lessThan($today) ? null : $date;
    }

    /**
     * Alias nama maskapai dari tabel airlines, contoh "garuda", "lion", "citilink", "airasia".
     *
     * @return array<string, array{0: list<int>, 1: string}>
     */
    private function airlineIndex(): array
    {
        return Cache::remember('chatbot.airline_index.v1', now()->addHour(), function (): array {
            $generic = ['air', 'airlines', 'airline', 'airways', 'indonesia', 'international', 'thai', 'royal', 'asia', 'the', 'aviation', 'service', 'my', 'sky', 'cargo', 'world', 'lao', 'myanmar', 'vietnam', 'malaysia', 'singapore', 'philippine', 'bangkok', 'cambodia', 'super', 'cebu', 'raya', 'pattaya', 'sun', 'tri', 'pacific', 'flyfirefly'];
            $index = [];
            $add = function (string $alias, int $id, string $label) use (&$index): void {
                $alias = trim(mb_strtolower($alias));
                if (mb_strlen($alias) < 3) {
                    return;
                }
                $index[$alias] ??= [[], $label];
                $index[$alias][0][] = $id;
            };

            foreach (Airline::query()->active()->get(['id', 'name']) as $airline) {
                $name = mb_strtolower((string) preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $airline->name));
                $add($name, $airline->id, $airline->name);

                $first = strtok($name, ' ');
                if ($first !== false && ! in_array($first, $generic, true)) {
                    $add($first, $airline->id, $airline->name);
                }

                if (str_contains(str_replace(' ', '', $name), 'airasia')) {
                    $add('airasia', $airline->id, 'AirAsia');
                    $add('air asia', $airline->id, 'AirAsia');
                }
            }

            $index['garuda indonesia'] = $index['garuda'] ?? [[], 'Garuda'];
            $index['lion air'] = $index['lion'] ?? [[], 'Lion Air'];
            $index['superairjet'] = $index['super air jet'] ?? [[], 'Super Air Jet'];
            $index['firefly'] = $index['flyfirefly'] ?? [[], 'FlyFirefly'];

            uksort($index, fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));

            return array_filter($index, fn (array $entry): bool => $entry[0] !== []);
        });
    }

    /** @param  list<string>  $keywords */
    private function containsAny(string $text, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if (preg_match('/\b'.preg_quote($keyword, '/').'\b/u', $text)) {
                return true;
            }
        }

        return false;
    }

    private function normalize(string $text): string
    {
        $text = mb_strtolower($text);
        $text = str_replace(["jum'at", 'jum at'], 'jumat', $text);
        $text = (string) preg_replace('/[^\p{L}\p{N}\s\/\-:.,]+/u', ' ', $text);
        $text = (string) preg_replace('/(?<!\d)[.,](?!\d)/u', ' ', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}