<?php

namespace App\Services\Chatbot;

/**
 * Hasil pemahaman satu pesan chatbot tentang penerbangan (rute, tanggal, preferensi).
 * Tempat disimpan sebagai array: ['label' => string, 'iata' => list<string>, 'kind' => string, 'source' => string].
 */
class FlightQuery
{
    /**
     * @param  array{label: string, iata: list<string>, kind: string, source: string}|null  $origin
     * @param  array{label: string, iata: list<string>, kind: string, source: string}|null  $destination
     * @param  array{0: int, 1: int, 2: string}|null  $timeWindow  jam mulai, jam selesai (lokal), label
     * @param  list<int>  $airlineIds
     */
    public function __construct(
        public ?array $origin = null,
        public ?array $destination = null,
        public ?string $dateFrom = null,
        public ?string $dateTo = null,
        public ?string $dateLabel = null,
        public ?string $sort = null,
        public ?array $timeWindow = null,
        public array $airlineIds = [],
        public ?string $airlineLabel = null,
        public ?string $seatClass = null,
        public ?int $passengers = null,
        public ?int $maxPrice = null,
        public ?string $flightIata = null,
        public string $intent = 'search',
        public bool $isFlightRelated = false,
        public bool $hasDetail = false,
        public ?string $unknownPlace = null,
    ) {}

    /** @return array<string, mixed> */
    public function toContext(): array
    {
        return [
            'origin' => $this->origin,
            'destination' => $this->destination,
            'dateFrom' => $this->dateFrom,
            'dateTo' => $this->dateTo,
            'dateLabel' => $this->dateLabel,
            'timeWindow' => $this->timeWindow,
            'airlineIds' => $this->airlineIds,
            'airlineLabel' => $this->airlineLabel,
            'seatClass' => $this->seatClass,
            'passengers' => $this->passengers,
            'maxPrice' => $this->maxPrice,
            'at' => now()->timestamp,
        ];
    }

    /** Salinan tanpa filter penyempit (jam, budget, maskapai) — dipakai saat hasil pencarian kosong. */
    public function withoutFilters(): self
    {
        $copy = clone $this;
        $copy->timeWindow = null;
        $copy->maxPrice = null;
        $copy->airlineIds = [];
        $copy->airlineLabel = null;

        return $copy;
    }

    /**
     * Pertanyaan lanjutan ("yang termurah?", "kalau lusa?") memakai rute & preferensi dari pertanyaan sebelumnya.
     *
     * @param  array<string, mixed>  $context
     */
    public function mergeContext(array $context): void
    {
        $this->origin ??= $context['origin'] ?? null;
        $this->destination ??= $context['destination'] ?? null;

        if ($this->dateFrom === null) {
            $this->dateFrom = $context['dateFrom'] ?? null;
            $this->dateTo = $context['dateTo'] ?? null;
            $this->dateLabel = $context['dateLabel'] ?? null;
        }

        $this->timeWindow ??= $context['timeWindow'] ?? null;
        $this->seatClass ??= $context['seatClass'] ?? null;
        $this->passengers ??= $context['passengers'] ?? null;
        $this->maxPrice ??= $context['maxPrice'] ?? null;

        if ($this->airlineIds === [] && ! empty($context['airlineIds'])) {
            $this->airlineIds = $context['airlineIds'];
            $this->airlineLabel = $context['airlineLabel'] ?? null;
        }
    }
}