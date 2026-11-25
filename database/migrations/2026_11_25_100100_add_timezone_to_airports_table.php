<?php

use App\Support\AirportTimezone;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Zona waktu bandara dibutuhkan untuk mengubah jam lokal AirLabs ke UTC,
 * plus indeks kode IATA/ICAO karena jadwal penerbangan dicari lewat kode tersebut.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('airports', function (Blueprint $table) {
            $table->string('iso_region', 10)->nullable()->after('iso_country');
            $table->string('timezone', 40)->default('Asia/Jakarta')->after('iso_region');
            $table->index('iata_code');
            $table->index('icao_code');
        });

        $this->backfillFromDataset();
    }

    public function down(): void
    {
        Schema::table('airports', function (Blueprint $table) {
            $table->dropIndex(['iata_code']);
            $table->dropIndex(['icao_code']);
            $table->dropColumn(['iso_region', 'timezone']);
        });
    }

    /** Mengisi iso_region dan timezone untuk baris bandara yang sudah ada. */
    private function backfillFromDataset(): void
    {
        $file = database_path('data/dataset_bandara_tubes.json');

        if (! file_exists($file) || ! DB::table('airports')->exists()) {
            return;
        }

        $dataset = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($file)), true) ?: [];

        foreach ($dataset as $airport) {
            $icao = $airport['icao_code'] ?? $airport['ident'] ?? null;

            if (! $icao) {
                continue;
            }

            DB::table('airports')->where('icao_code', $icao)->update([
                'iso_region' => $airport['iso_region'] ?? null,
                'timezone' => AirportTimezone::resolve($airport['iso_country'] ?? null, $airport['iso_region'] ?? null),
            ]);
        }
    }
};
