<?php

namespace App\Console\Commands;

use App\Services\ActivityLogger;
use App\Services\AirLabsClient;
use App\Services\FlightSyncService;
use Illuminate\Console\Command;
use Throwable;

class AirLabsSyncCommand extends Command
{
    protected $signature = 'airlabs:sync
        {airports?* : Kode IATA bandara keberangkatan, contoh CGK DPS}
        {--halaman= : Jumlah halaman per bandara (50 penerbangan per halaman, 1 halaman = 1 request)}';

    protected $description = 'Ambil jadwal penerbangan real-time dari AirLabs ke tabel flights';

    public function handle(FlightSyncService $sync, AirLabsClient $client, ActivityLogger $activity): int
    {
        $airports = $this->argument('airports') ?: config('services.airlabs.sync_airports', []);

        if ($airports === []) {
            $this->error('Tidak ada bandara. Isi AIRLABS_SYNC_AIRPORTS di .env atau tulis kodenya, contoh: php artisan airlabs:sync CGK');

            return self::FAILURE;
        }

        $pages = $this->option('halaman') !== null ? max(1, (int) $this->option('halaman')) : null;
        $rows = [];
        $hasFailure = false;

        foreach ($airports as $iata) {
            try {
                $result = $sync->syncAirport($iata, $pages);
                $rows[] = [
                    $result['airport'],
                    $result['pages'].' ('.$result['fetched'].($result['total'] !== null ? ' dari '.$result['total'] : '').')',
                    $result['saved'],
                    $result['projected'],
                    $result['skipped'],
                    $result['status_changes'],
                    'OK',
                ];
            } catch (Throwable $exception) {
                $hasFailure = true;
                $rows[] = [strtoupper($iata), '-', '-', '-', '-', '-', $exception->getMessage()];
            }
        }

        $this->table(['Bandara', 'Halaman (diambil)', 'Disimpan', 'Proyeksi', 'Dilewati', 'Status berubah', 'Keterangan'], $rows);
        $this->line('Sisa kuota AirLabs bulan ini: '.$client->remainingQuota().' dari '.$client->monthlyLimit().' request.');

        $activity->log('airlabs.sync', null, ['airports' => $airports, 'source' => 'console']);

        return $hasFailure ? self::FAILURE : self::SUCCESS;
    }
}