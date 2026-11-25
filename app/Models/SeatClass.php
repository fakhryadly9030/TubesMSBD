<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Kelas kabin beserta pengali harga (tabel referensi). */
class SeatClass extends Model
{
    protected $primaryKey = 'code';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'multiplier' => 'float',
            'baggage_kg' => 'integer',
        ];
    }

    /** @param  Builder<self>  $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order');
    }

    public function localizedLabel(): string
    {
        $key = 'messages.seat_class_'.$this->code.'_label';
        $translated = __($key);

        return $translated !== $key ? $translated : $this->label;
    }

    public function localizedPerk(): string
    {
        $key = 'messages.seat_class_'.$this->code.'_perk';
        $translated = __($key);

        return $translated !== $key ? $translated : $this->perk;
    }
}
