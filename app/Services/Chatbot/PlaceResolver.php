<?php

namespace App\Services\Chatbot;

use App\Models\Airport;
use App\Services\FusekiService;
use App\Services\IslandResolver;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Mengenali nama tempat (kota, bandara, kode IATA, pulau, negara) di kalimat pengguna
 * dan mengubahnya menjadi daftar kode IATA bandara.
 * Sumber utama: data RDF bandara di Apache Jena Fuseki (af:municipality, af:keywords,
 * af:island, af:countryCode, rdfs:label); cadangan: tabel airports PostgreSQL.
 */
class PlaceResolver
{
    /** Alias kota populer yang tidak tertulis persis di dataset (contoh: Medan, Bali, Jogja). */
    private const CITY_ALIASES = [
        'jakarta' => ['Jakarta', ['CGK', 'HLP']], 'jkt' => ['Jakarta', ['CGK', 'HLP']],
        'bali' => ['Bali (Denpasar)', ['DPS']], 'denpasar' => ['Denpasar', ['DPS']],
        'jogja' => ['Yogyakarta', ['YIA', 'JOG']], 'yogya' => ['Yogyakarta', ['YIA', 'JOG']], 'jogjakarta' => ['Yogyakarta', ['YIA', 'JOG']],
        'medan' => ['Medan', ['KNO']], 'surabaya' => ['Surabaya', ['SUB']], 'makassar' => ['Makassar', ['UPG']],
        'bandung' => ['Bandung', ['BDO']], 'solo' => ['Solo', ['SOC']], 'semarang' => ['Semarang', ['SRG']],
        'lombok' => ['Lombok', ['LOP']], 'mataram' => ['Lombok', ['LOP']], 'labuan bajo' => ['Labuan Bajo', ['LBJ']],
        'aceh' => ['Banda Aceh', ['BTJ']], 'banda aceh' => ['Banda Aceh', ['BTJ']], 'lampung' => ['Lampung', ['TKG']],
        'bandar lampung' => ['Lampung', ['TKG']], 'bangka' => ['Pangkal Pinang', ['PGK']], 'belitung' => ['Belitung', ['TJQ']],
        'samarinda' => ['Samarinda', ['AAP']], 'manado' => ['Manado', ['MDC']], 'kupang' => ['Kupang', ['KOE']],
        'jayapura' => ['Jayapura', ['DJJ']], 'singapura' => ['Singapura', ['SIN']], 'singapore' => ['Singapura', ['SIN']],
        'kuala lumpur' => ['Kuala Lumpur', ['KUL', 'SZB']], 'kl' => ['Kuala Lumpur', ['KUL', 'SZB']], 'penang' => ['Penang', ['PEN']],
        'johor' => ['Johor Bahru', ['JHB']], 'johor bahru' => ['Johor Bahru', ['JHB']], 'kota kinabalu' => ['Kota Kinabalu', ['BKI']],
        'bangkok' => ['Bangkok', ['BKK', 'DMK']], 'phuket' => ['Phuket', ['HKT']], 'chiang mai' => ['Chiang Mai', ['CNX']],
        'krabi' => ['Krabi', ['KBV']], 'manila' => ['Manila', ['MNL']], 'cebu' => ['Cebu', ['CEB']], 'davao' => ['Davao', ['DVO']],
        'hanoi' => ['Hanoi', ['HAN']], 'ho chi minh' => ['Ho Chi Minh', ['SGN']], 'saigon' => ['Ho Chi Minh', ['SGN']],
        'da nang' => ['Da Nang', ['DAD']], 'danang' => ['Da Nang', ['DAD']], 'phu quoc' => ['Phu Quoc', ['PQC']],
        'phnom penh' => ['Phnom Penh', ['PNH', 'KTI']], 'siem reap' => ['Siem Reap', ['REP', 'SAI']], 'vientiane' => ['Vientiane', ['VTE']],
        'yangon' => ['Yangon', ['RGN']], 'mandalay' => ['Mandalay', ['MDL']], 'dili' => ['Dili', ['DIL']],
        'brunei' => ['Brunei', ['BWN']], 'bandar seri begawan' => ['Bandar Seri Begawan', ['BWN']],
    ];

    /** @var array<string, string> */
    private const COUNTRIES = [
        'indonesia' => 'ID', 'malaysia' => 'MY', 'thailand' => 'TH', 'vietnam' => 'VN', 'filipina' => 'PH',
        'philippines' => 'PH', 'kamboja' => 'KH', 'cambodia' => 'KH', 'laos' => 'LA', 'myanmar' => 'MM', 'timor leste' => 'TL',
    ];

    /** @var array<string, string> nama negara di dataset/Fuseki -> kode ISO */
    private const COUNTRY_NAME_CODES = [
        'Indonesia' => 'ID', 'Malaysia' => 'MY', 'Thailand' => 'TH', 'Vietnam' => 'VN', 'Filipina' => 'PH',
        'Kamboja' => 'KH', 'Laos' => 'LA', 'Myanmar' => 'MM', 'Timor Leste' => 'TL', 'Singapore' => 'SG', 'Brunei Darussalam' => 'BN',
    ];

    /** Kata umum yang tidak boleh dianggap nama tempat. */
    private const STOPWORDS = [
        'dan', 'yang', 'yg', 'ke', 'dari', 'di', 'apa', 'ada', 'ini', 'itu', 'mau', 'pagi', 'siang', 'sore', 'malam', 'besok',
        'lusa', 'harga', 'tiket', 'murah', 'mahal', 'bisa', 'kota', 'pulau', 'bandara', 'tanggal', 'jam', 'hari', 'saya', 'aku',
        'kamu', 'untuk', 'dengan', 'pesawat', 'paling', 'air', 'baru', 'tengah', 'utara', 'selatan', 'barat', 'timur', 'raya',
        'city', 'island', 'international', 'airport', 'java', 'new', 'old', 'bay', 'base', 'field',
    ];

    public function __construct(private FusekiService $fuseki) {}

    /**
     * Cocokkan awal teks dengan nama tempat terpanjang, contoh "bali besok pagi" -> Bali.
     *
     * @return array{label: string, iata: list<string>, kind: string, source: string}|null
     */
    public function resolvePrefix(string $text): ?array
    {
        $words = $this->words($text);

        for ($length = min(5, count($words)); $length >= 1; $length--) {
            if ($place = $this->lookup(implode(' ', array_slice($words, 0, $length)), true)) {
                return $place;
            }
        }

        return null;
    }

    /**
     * Cocokkan akhir teks dengan nama tempat terpanjang, contoh "tiket murah jakarta" -> Jakarta.
     *
     * @return array{label: string, iata: list<string>, kind: string, source: string}|null
     */
    public function resolveSuffix(string $text): ?array
    {
        $words = $this->words($text);

        for ($length = min(5, count($words)); $length >= 1; $length--) {
            if ($place = $this->lookup(implode(' ', array_slice($words, -$length)), true)) {
                return $place;
            }
        }

        return null;
    }

    /**
     * Semua tempat yang disebut di kalimat, berurutan dari kiri ke kanan.
     *
     * @return list<array{label: string, iata: list<string>, kind: string, source: string}>
     */
    public function findAll(string $text, string $rawText = ''): array
    {
        $words = $this->words($text);
        $found = [];
        $index = 0;

        while ($index < count($words)) {
            $match = null;

            for ($length = min(5, count($words) - $index); $length >= 1; $length--) {
                $phrase = implode(' ', array_slice($words, $index, $length));
                $allowCode = $length === 1 && preg_match('/\b'.preg_quote(strtoupper($phrase), '/').'\b/', $rawText) === 1;

                if ($place = $this->lookup($phrase, $allowCode)) {
                    $match = [$place, $length];
                    break;
                }
            }

            if ($match) {
                $found[] = $match[0];
                $index += $match[1];
            } else {
                $index++;
            }
        }

        return $found;
    }

    /** Sumber gazetteer yang sedang dipakai: "fuseki" atau "database". */
    public function source(): string
    {
        return $this->gazetteer()['source'];
    }

    /** @return array{label: string, iata: list<string>, kind: string, source: string}|null */
    private function lookup(string $phrase, bool $allowCode): ?array
    {
        $phrase = trim($phrase);

        if ($phrase === '' || in_array($phrase, self::STOPWORDS, true)) {
            return null;
        }

        $gazetteer = $this->gazetteer();

        if (isset($gazetteer['places'][$phrase])) {
            return $gazetteer['places'][$phrase];
        }

        if ($allowCode && strlen($phrase) === 3 && isset($gazetteer['codes'][$phrase])) {
            return $gazetteer['codes'][$phrase];
        }

        return null;
    }

    /** @return list<string> */
    private function words(string $text): array
    {
        return preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /**
     * @return array{source: string, places: array<string, array<string, mixed>>, codes: array<string, array<string, mixed>>}
     */
    private function gazetteer(): array
    {
        return Cache::remember('chatbot.gazetteer.v1', now()->addHour(), fn (): array => $this->build());
    }

    /** @return array{source: string, places: array<string, array<string, mixed>>, codes: array<string, array<string, mixed>>} */
    private function build(): array
    {
        $known = Airport::query()->whereNotNull('iata_code')->pluck('iata_code')->flip();

        try {
            $airports = $this->fuseki->airports();
        } catch (Throwable) {
            $airports = [];
        }

        $source = 'fuseki';

        if ($airports === []) {
            $source = 'database';
            $airports = Airport::query()->whereNotNull('iata_code')->get()->map(fn (Airport $airport): array => [
                'iata_code' => $airport->iata_code,
                'name' => $airport->name,
                'municipality' => $airport->municipality,
                'keywords' => null,
                'iso_region' => $airport->iso_region,
                'iso_country' => $airport->iso_country,
                'latitude_deg' => $airport->latitude_deg,
                'longitude_deg' => $airport->longitude_deg,
                'island' => IslandResolver::resolve([
                    'iso_region' => $airport->iso_region,
                    'municipality' => $airport->municipality,
                    'latitude_deg' => $airport->latitude_deg,
                    'longitude_deg' => $airport->longitude_deg,
                ]),
            ])->all();
        }

        $places = [];
        $codes = [];
        $add = function (string $key, string $label, string $iata, string $kind) use (&$places, $source): void {
            $key = $this->normalizeKey($key);

            if (mb_strlen($key) < 3 || in_array($key, self::STOPWORDS, true)) {
                return;
            }

            $places[$key] ??= ['label' => $label, 'iata' => [], 'kind' => $kind, 'source' => $source];
            $places[$key]['iata'] = array_values(array_unique([...$places[$key]['iata'], $iata]));
        };

        foreach ($airports as $airport) {
            $iata = strtoupper((string) ($airport['iata_code'] ?? ''));

            if ($iata === '' || ! $known->has($iata)) {
                continue;
            }

            $city = trim((string) ($airport['municipality'] ?? ''));
            $codes[strtolower($iata)] = ['label' => trim(($city ?: $airport['name']).' ('.$iata.')'), 'iata' => [$iata], 'kind' => 'airport', 'source' => $source];

            $shortName = trim((string) preg_replace('/\b(international|airport|bandar udara|bandara|internasional|air base)\b/i', '', (string) $airport['name']));
            if (mb_strlen($shortName) >= 5) {
                $add($shortName, $airport['name'], $iata, 'airport');
            }

            foreach (preg_split('/[,\/()]+/', $city) ?: [] as $part) {
                $add($part, trim($part), $iata, 'city');
            }

            foreach (explode(',', (string) ($airport['keywords'] ?? '')) as $keyword) {
                $keyword = trim($keyword);
                if (mb_strlen($keyword) >= 4 && ! preg_match('/^[A-Z]{4}$/', $keyword)) {
                    $add($keyword, $keyword, $iata, 'city');
                }
            }

            if (filled($airport['island'] ?? null)) {
                $add($airport['island'], 'Pulau '.$airport['island'], $iata, 'island');
            }

            $countryCode = self::COUNTRY_NAME_CODES[$airport['iso_country'] ?? ''] ?? null;
            foreach (array_keys(self::COUNTRIES, $countryCode, true) as $alias) {
                $add($alias, ucwords($alias), $iata, 'country');
            }
        }

        // Alias kota buatan tangan menang atas hasil otomatis.
        foreach (self::CITY_ALIASES as $alias => [$label, $iatas]) {
            $iatas = array_values(array_filter($iatas, fn (string $code): bool => $known->has($code)));
            if ($iatas !== []) {
                $places[$alias] = ['label' => $label, 'iata' => $iatas, 'kind' => 'city', 'source' => $source];
            }
        }

        return ['source' => $source, 'places' => $places, 'codes' => $codes];
    }

    private function normalizeKey(string $text): string
    {
        $text = mb_strtolower(trim($text));
        $text = (string) preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}