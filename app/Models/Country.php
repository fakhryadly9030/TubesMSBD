<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Negara ASEAN (tabel referensi). */
class Country extends Model
{
    protected $primaryKey = 'code';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = [];

    /** @return HasMany<Airline, $this> */
    public function airlines(): HasMany
    {
        return $this->hasMany(Airline::class, 'country_code', 'code');
    }
}

