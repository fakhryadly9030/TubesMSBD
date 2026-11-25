<?php

namespace App\Models\Log;

use Illuminate\Database\Eloquent\Model;

/** Jejak aktivitas pengguna/admin (database log: pgsql_log). */
class ActivityLog extends Model
{
    protected $connection = 'pgsql_log';

    public const UPDATED_AT = null;

    protected $dateFormat = 'Y-m-d H:i:sP';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['properties' => 'array'];
    }
}
