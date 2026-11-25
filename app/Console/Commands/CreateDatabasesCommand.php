<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Throwable;

class CreateDatabasesCommand extends Command
{
    protected $signature = 'aerofind:create-databases {--test : Buat juga database untuk pengujian (php artisan test)}';

    protected $description = 'Membuat database PostgreSQL transaksi dan log bila belum ada';

    public function handle(): int
    {
        $names = [
            config('database.connections.pgsql.database'),
            config('database.connections.pgsql_log.database'),
        ];

        if ($this->option('test')) {
            $names[] = 'tubes_msbd_test';
            $names[] = 'tubes_msbd_log_test';
        }

        // Terhubung ke database bawaan "postgres" karena database tujuan mungkin belum ada.
        Config::set('database.connections.pgsql_admin', array_merge(
            config('database.connections.pgsql'),
            ['database' => 'postgres']
        ));

        try {
            $connection = DB::connection('pgsql_admin');

            foreach (array_unique(array_filter($names)) as $name) {
                $exists = $connection->scalar('SELECT 1 FROM pg_database WHERE datname = ?', [$name]);

                if ($exists) {
                    $this->line("- {$name} sudah ada");

                    continue;
                }

                $connection->statement('CREATE DATABASE "'.str_replace('"', '""', $name).'"');
                $this->info("- {$name} dibuat");
            }
        } catch (Throwable $exception) {
            $this->error('Gagal membuat database: '.$exception->getMessage());

            return self::FAILURE;
        } finally {
            DB::purge('pgsql_admin');
        }

        $this->newLine();
        $this->line('Lanjutkan dengan: php artisan migrate lalu php artisan db:seed');

        return self::SUCCESS;
    }
}
