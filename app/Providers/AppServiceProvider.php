<?php

namespace App\Providers;

use App\Support\DatabaseContext;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Perintah artisan dan scheduler (kedaluwarsa pesanan, sinkron AirLabs) bekerja
        // untuk semua pengguna: koneksinya diberi peran "sistem" untuk Row-Level Security.
        if ($this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
            Event::listen(ConnectionEstablished::class, function (ConnectionEstablished $event): void {
                if ($event->connectionName === config('database.default')) {
                    DatabaseContext::apply(null, DatabaseContext::SYSTEM, $event->connection);
                }
            });
        }
    }
}