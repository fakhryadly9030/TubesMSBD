<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Maskapai ASEAN (sumber: database/data/asean_airlines.json). */
class Airline extends Model
{
    protected $fillable = ['iata_code', 'icao_code', 'name', 'country_code', 'logo_url', 'price_factor', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'price_factor' => 'float'];
    }

    public function getRouteKeyName(): string
    {
        return 'iata_code';
    }

    /** @return BelongsTo<Country, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_code', 'code');
    }

    /** @return HasMany<Flight, $this> */
    public function flights(): HasMany
    {
        return $this->hasMany(Flight::class);
    }

    /** @param  Builder<self>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** Warna cadangan (deterministik) bila logo gagal dimuat. */
    protected function color(): Attribute
    {
        return Attribute::get(fn (): string => 'hsl('.(crc32((string) $this->iata_code) % 360).', 55%, 45%)');
    }
}