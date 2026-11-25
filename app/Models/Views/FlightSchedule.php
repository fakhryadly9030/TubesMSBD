<?php

namespace App\Models\Views;

use App\Models\Airline;
use App\Models\Flight;
use App\Support\AirportTimezone;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model read-only untuk view v_jadwal_penerbangan (flights + airlines + airports + harga mulai).
 * Dipakai untuk pencarian, papan keberangkatan, dan detail penerbangan.
 */
class FlightSchedule extends Model
{
    public const STATUS_LABELS = [
        'scheduled' => 'Terjadwal',
        'delayed' => 'Terlambat',
        'active' => 'Sedang Terbang',
        'landed' => 'Mendarat',
        'cancelled' => 'Dibatalkan',
        'unknown' => 'Menunggu Update',
    ];

    protected $table = 'v_jadwal_penerbangan';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'flight_date' => 'date',
            'departure_at' => 'datetime',
            'arrival_at' => 'datetime',
            'estimated_departure_at' => 'datetime',
            'estimated_arrival_at' => 'datetime',
            'last_synced_at' => 'datetime',
            'duration_minutes' => 'integer',
            'delay_minutes' => 'integer',
            'seats_total' => 'integer',
            'seats_available' => 'integer',
            'harga_mulai' => 'integer',
            'bisa_dipesan' => 'boolean',
        ];
    }

    /** @return BelongsTo<Airline, $this> */
    public function airline(): BelongsTo
    {
        return $this->belongsTo(Airline::class);
    }

    /** @return BelongsTo<Flight, $this> */
    public function flight(): BelongsTo
    {
        return $this->belongsTo(Flight::class, 'id');
    }

    /** @param  Builder<self>  $query */
    public function scopeBookable(Builder $query): void
    {
        $query->where('bisa_dipesan', true);
    }

    public function departureLocal(): CarbonInterface
    {
        return $this->departure_at->copy()->setTimezone($this->dep_timezone ?: 'UTC');
    }

    public function arrivalLocal(): CarbonInterface
    {
        return $this->arrival_at->copy()->setTimezone($this->arr_timezone ?: 'UTC');
    }

    public function estimatedDepartureLocal(): ?CarbonInterface
    {
        return $this->estimated_departure_at?->copy()->setTimezone($this->dep_timezone ?: 'UTC');
    }

    public function depTzLabel(): string
    {
        return AirportTimezone::label($this->dep_timezone);
    }

    public function arrTzLabel(): string
    {
        return AirportTimezone::label($this->arr_timezone);
    }

    public function durationLabel(): string
    {
        $minutes = max(0, (int) $this->duration_minutes);

        return intdiv($minutes, 60).__('messages.unit_hour_short').' '.str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT).'m';
    }

    public function isRealtime(): bool
    {
        return $this->source === 'airlabs';
    }

    /** Status untuk tampilan: menggabungkan status AirLabs, delay, dan waktu sekarang. */
    public function statusKey(): string
    {
        return match (true) {
            in_array($this->status, ['cancelled', 'landed', 'active'], true) => $this->status,
            $this->delay_minutes > 0 => 'delayed',
            $this->departure_at->isPast() => 'unknown',
            default => 'scheduled',
        };
    }

    public function statusLabel(): string
    {
        $statusKey = $this->statusKey();
        $msgKey = 'messages.flight_status_'.$statusKey;
        $translated = __($msgKey);
        $label = $translated !== $msgKey ? $translated : self::STATUS_LABELS[$statusKey];

        return $statusKey === 'delayed' ? $label.' '.$this->delay_minutes.' '.__('messages.unit_min_short') : $label;
    }

    /**
     * Data ringkas untuk pembaruan status real-time di browser.
     *
     * @return array<string, mixed>
     */
    public function toStatusPayload(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->statusKey(),
            'label' => $this->statusLabel(),
            'delay_minutes' => $this->delay_minutes,
            'estimated_departure' => $this->estimatedDepartureLocal()?->format('H:i'),
            'gate' => $this->dep_gate,
            'terminal' => $this->dep_terminal,
            'seats_available' => $this->seats_available,
            'bookable' => $this->bisa_dipesan,
            'synced_at' => $this->last_synced_at?->toIso8601String(),
        ];
    }
}
