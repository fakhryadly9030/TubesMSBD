<?php

namespace App\Models\Log;

use Illuminate\Database\Eloquent\Model;

/** Riwayat perubahan status/delay penerbangan (database log: pgsql_log). */
class FlightStatusLog extends Model
{
    protected $connection = 'pgsql_log';

    public $timestamps = false;

    protected $dateFormat = 'Y-m-d H:i:sP';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'flight_date' => 'date',
            'recorded_at' => 'datetime',
            'old_delay_minutes' => 'integer',
            'new_delay_minutes' => 'integer',
        ];
    }
}
