<?php

namespace App\Services;

use App\Models\Log\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Menulis jejak aktivitas ke database log (pgsql_log).
 * Dipanggil SETELAH transaksi utama selesai; bila database log bermasalah,
 * transaksi pengguna tetap berhasil (kegagalan log hanya dilaporkan).
 */
class ActivityLogger
{
    /** @param  array<string, mixed>  $properties */
    public function log(string $action, ?Model $subject = null, array $properties = [], ?User $user = null): void
    {
        try {
            ActivityLog::query()->create([
                'user_id' => $user?->id ?? auth()->id(),
                'action' => $action,
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject ? (string) $subject->getRouteKey() : null,
                'properties' => $properties ?: null,
                'ip_address' => app()->runningInConsole() ? null : request()->ip(),
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
