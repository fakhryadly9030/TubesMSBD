<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu penerbangan pada satu tanggal (hasil sinkronisasi AirLabs atau proyeksi jadwal harian).
 * Kolom waktu bertipe timestamptz; format tanggal memakai offset agar zona waktu tidak hilang.
 */
class Flight extends Model
{
    protected $dateFormat = 'Y-m-d H:i:sP';

    protected $guarded = ['id', 'duration_minutes'];

    protected function casts(): array
    {
        return [
            'flight_date' => 'date',
            'departure_at' => 'datetime',
            'arrival_at' => 'datetime',
            'estimated_departure_at' => 'datetime',
            'estimated_arrival_at' => 'datetime',
            'last_synced_at' => 'datetime',
            'base_price' => 'integer',
            'seats_total' => 'integer',
            'seats_available' => 'integer',
            'delay_minutes' => 'integer',
            'duration_minutes' => 'integer',
        ];
    }

    /** @return BelongsTo<Airline, $this> */
    public function airline(): BelongsTo
    {
        return $this->belongsTo(Airline::class);
    }

    /** @return BelongsTo<Airport, $this> */
    public function departureAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'departure_airport_id', 'airport_id');
    }

    /** @return BelongsTo<Airport, $this> */
    public function arrivalAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'arrival_airport_id', 'airport_id');
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
