<?php

namespace App\Support;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;

/**
 * Mengisi konteks Row-Level Security PostgreSQL (app.user_id dan app.peran).
 * Nilai di-set ulang di awal setiap request, jadi koneksi yang dipakai ulang
 * tidak membawa identitas pengguna sebelumnya.
 */
final class DatabaseContext
{
    public const ANONYMOUS = 'anonim';

    public const USER = 'pengguna';

    public const ADMIN = 'admin';

    public const SYSTEM = 'sistem';

    public static function apply(?int $userId, string $role, ?ConnectionInterface $connection = null): void
    {
        $connection ??= DB::connection();

        if ($connection->getDriverName() !== 'pgsql') {
            return;
        }

        $connection->select(
            "SELECT set_config('app.user_id', ?, false), set_config('app.peran', ?, false)",
            [$userId === null ? '' : (string) $userId, $role]
        );
    }
}
