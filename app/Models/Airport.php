<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Airport extends Model
{
    protected $table = 'airports';

    protected $primaryKey = 'airport_id';

    protected $guarded = ['airport_id'];

    /** @return HasMany<Flight, $this> */
    public function departures(): HasMany
    {
        return $this->hasMany(Flight::class, 'departure_airport_id', 'airport_id');
    }

    /** @return HasMany<Flight, $this> */
    public function arrivals(): HasMany
    {
        return $this->hasMany(Flight::class, 'arrival_airport_id', 'airport_id');
    }
}
