<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Database kedua (koneksi pgsql_log): log & cache, terpisah dari database transaksi.
 * - api_request_logs   : setiap panggilan AirLabs (dipakai juga untuk menghitung kuota bulanan).
 * - flight_status_logs : riwayat perubahan status/delay penerbangan hasil sinkronisasi real-time.
 * - activity_logs      : jejak aktivitas pengguna & admin (top up, bayar, batal, sinkron).
 * Karena beda database, kolom *_id di sini tidak memakai foreign key ke database transaksi.
 */
return new class extends Migration
{
    protected $connection = 'pgsql_log';

    public function up(): void
    {
        $schema = Schema::connection($this->connection);

        // migrate:fresh hanya mengosongkan database default, jadi sisa tabel log lama dibersihkan dulu.
        DB::connection($this->connection)->unprepared('DROP VIEW IF EXISTS v_pemakaian_api_bulanan');
        $schema->dropIfExists('activity_logs');
        $schema->dropIfExists('flight_status_logs');
        $schema->dropIfExists('api_request_logs');

        $schema->create('api_request_logs', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 20)->default('airlabs');
            $table->string('endpoint', 60);
            $table->jsonb('params')->nullable();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->boolean('success')->default(false);
            $table->unsignedInteger('result_count')->default(0);
            $table->text('error_message')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->jsonb('response_body')->nullable();
            $table->timestampTz('requested_at')->useCurrent();

            $table->index(['provider', 'requested_at']);
        });

        $schema->create('flight_status_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('flight_id')->comment('flights.id di database transaksi');
            $table->string('flight_iata', 12);
            $table->date('flight_date');
            $table->string('old_status', 20)->nullable();
            $table->string('new_status', 20);
            $table->smallInteger('old_delay_minutes')->nullable();
            $table->smallInteger('new_delay_minutes')->default(0);
            $table->timestampTz('recorded_at')->useCurrent();

            $table->index(['flight_id', 'recorded_at']);
        });

        $schema->create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->comment('users.id di database transaksi');
            $table->string('action', 60);
            $table->string('subject_type', 60)->nullable();
            $table->string('subject_id', 40)->nullable();
            $table->jsonb('properties')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
            $table->index('action');
        });

        DB::connection($this->connection)->unprepared(<<<'SQL'
CREATE OR REPLACE VIEW v_pemakaian_api_bulanan AS
SELECT
    provider,
    date_trunc('month', requested_at AT TIME ZONE 'Asia/Jakarta')::date AS bulan,
    count(*)                                                     AS jumlah_request,
    count(*) FILTER (WHERE success)                              AS berhasil,
    count(*) FILTER (WHERE NOT success)                          AS gagal,
    COALESCE(sum(result_count), 0)                               AS total_baris,
    round(avg(duration_ms))                                      AS rata_durasi_ms
FROM api_request_logs
GROUP BY 1, 2;
SQL);
    }

    public function down(): void
    {
        DB::connection($this->connection)->unprepared('DROP VIEW IF EXISTS v_pemakaian_api_bulanan');

        $schema = Schema::connection($this->connection);
        $schema->dropIfExists('activity_logs');
        $schema->dropIfExists('flight_status_logs');
        $schema->dropIfExists('api_request_logs');
    }
};
