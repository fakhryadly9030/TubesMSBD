<?php

namespace App\Services;

use App\Exceptions\AirLabsException;
use App\Models\Log\ApiRequestLog;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Klien REST AirLabs v9. Setiap request dicatat ke database log (api_request_logs)
 * dan dipakai untuk menjaga kuota bulanan paket gratis.
 */
class AirLabsClient
{
    public function isConfigured(): bool
    {
        return filled(config('services.airlabs.key'));
    }

    public function monthlyLimit(): int
    {
        return (int) config('services.airlabs.monthly_limit', 900);
    }

    /** Request yang benar-benar sampai ke AirLabs bulan ini (gagal koneksi tidak dihitung). */
    public function usedThisMonth(): int
    {
        try {
            return ApiRequestLog::query()->thisMonth()->whereNotNull('http_status')->count();
        } catch (Throwable $exception) {
            report($exception);

            return 0;
        }
    }

    public function remainingQuota(): int
    {
        return max(0, $this->monthlyLimit() - $this->usedThisMonth());
    }

    /**
     * Jadwal keberangkatan/kedatangan real-time (maksimal ±10 jam ke depan).
     * Satu halaman berisi paling banyak AIRLABS_LIMIT baris (50 untuk key gratis);
     * halaman berikutnya diambil dengan offset selama AirLabs menjawab has_more = true.
     * Setiap halaman = 1 request (memotong kuota).
     *
     * @param  array<string, scalar>  $params
     * @return array{rows: list<array<string, mixed>>, pages: int, total: int|null}
     */
    public function schedules(array $params, int $maxPages = 1): array
    {
        $limit = (int) ($params['limit'] ?? config('services.airlabs.limit', 50));
        $rows = [];
        $pages = 0;
        $total = null;

        do {
            $page = $this->get('schedules', $params + ['limit' => $limit, 'offset' => $pages * $limit]);
            $rows = array_merge($rows, $page['rows']);
            $total = $page['total'] ?? $total;
            $pages++;
        } while ($page['has_more'] && $pages < max(1, $maxPages) && $this->remainingQuota() > 0);

        return ['rows' => $rows, 'pages' => $pages, 'total' => $total];
    }

    /**
     * @param  array<string, scalar>  $params
     * @return array{rows: list<array<string, mixed>>, has_more: bool, total: int|null}
     */
    private function get(string $endpoint, array $params): array
    {
        if (! $this->isConfigured()) {
            throw new AirLabsException('API key AirLabs belum diatur. Isi AIRLABS_API_KEY di file .env.');
        }

        if ($this->remainingQuota() <= 0) {
            throw new AirLabsException('Kuota bulanan AirLabs ('.$this->monthlyLimit().' request) sudah habis.');
        }

        $startedAt = microtime(true);
        $log = ['provider' => 'airlabs', 'endpoint' => $endpoint, 'params' => $params];

        try {
            $response = Http::baseUrl((string) config('services.airlabs.base_url'))
                ->timeout((int) config('services.airlabs.timeout', 15))
                ->withOptions(['verify' => (bool) config('services.airlabs.verify_ssl', true)])
                ->acceptJson()
                ->get($endpoint, $params + ['api_key' => config('services.airlabs.key')]);
        } catch (ConnectionException $exception) {
            $this->record($log + ['success' => false, 'error_message' => $exception->getMessage()], $startedAt);

            throw new AirLabsException('Tidak bisa terhubung ke AirLabs: '.$exception->getMessage(), previous: $exception);
        }

        $body = $response->json();
        $error = is_array($body) ? ($body['error']['message'] ?? $body['error']['code'] ?? null) : 'Respons bukan JSON';
        $rows = is_array($body) ? ($body['response'] ?? (array_is_list($body) ? $body : [])) : [];
        $rows = is_array($rows) && array_is_list($rows) ? $rows : [];
        $isSuccessful = $response->successful() && $error === null;

        $this->record($log + [
            'http_status' => $response->status(),
            'success' => $isSuccessful,
            'result_count' => count($rows),
            'error_message' => $isSuccessful ? null : (string) ($error ?? 'HTTP '.$response->status()),
            'response_body' => is_array($body) ? $this->trimBody($body) : null,
        ], $startedAt);

        if (! $isSuccessful) {
            throw new AirLabsException('AirLabs menolak permintaan: '.($error ?? 'HTTP '.$response->status()));
        }

        return [
            'rows' => $rows,
            'has_more' => (bool) ($body['request']['has_more'] ?? false),
            'total' => isset($body['request']['total_items']) ? (int) $body['request']['total_items'] : null,
        ];
    }

    /** @param  array<string, mixed>  $attributes */
    private function record(array $attributes, float $startedAt): void
    {
        try {
            ApiRequestLog::query()->create($attributes + [
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'requested_at' => now(),
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * Respons disimpan tanpa data sensitif dan dibatasi 200 baris.
     *
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function trimBody(array $body): array
    {
        unset($body['request']['key'], $body['request']['params']['api_key']);

        if (isset($body['response']) && is_array($body['response']) && array_is_list($body['response'])) {
            $body['response'] = array_slice($body['response'], 0, 200);
        }

        return $body;
    }
}