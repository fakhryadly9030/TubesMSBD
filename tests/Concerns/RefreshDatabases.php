<?php

namespace Tests\Concerns;

use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * RefreshDatabase untuk dua database sekaligus: transaksi (pgsql) dan log (pgsql_log).
 * Butuh database tubes_msbd_test dan tubes_msbd_log_test (php artisan aerofind:create-databases --test).
 */
trait RefreshDatabases
{
    use RefreshDatabase;

    /** @return list<string|null> */
    protected function connectionsToTransact(): array
    {
        return [null, 'pgsql_log'];
    }

    protected function shouldDropViews(): bool
    {
        return true;
    }
}
