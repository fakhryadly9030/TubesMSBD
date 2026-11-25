<?php

namespace App\Models\Log;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Log panggilan API eksternal (database log: pgsql_log). */
class ApiRequestLog extends Model
{
    protected $connection = 'pgsql_log';

    public $timestamps = false;

    protected $dateFormat = 'Y-m-d H:i:sP';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'params' => 'array',
            'response_body' => 'array',
            'success' => 'boolean',
            'requested_at' => 'datetime',
        ];
    }

    /** @param  Builder<self>  $query */
    public function scopeThisMonth(Builder $query, string $provider = 'airlabs'): void
    {
        $query->where('provider', $provider)
            ->where('requested_at', '>=', now('Asia/Jakarta')->startOfMonth());
    }
}
