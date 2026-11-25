<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Maskapai (dari asean_airlines.json) dan jadwal penerbangan (dari AirLabs).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('airlines', function (Blueprint $table) {
            $table->id();
            $table->string('iata_code', 3)->unique();
            $table->string('icao_code', 4)->nullable()->unique();
            $table->string('name', 120);
            $table->char('country_code', 2);
            $table->string('logo_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('country_code')->references('code')->on('countries')->restrictOnDelete();
            $table->index('country_code');
        });

        Schema::create('flights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('airline_id')->constrained('airlines')->restrictOnDelete();
            $table->string('flight_number', 10);
            $table->string('flight_iata', 12);
            $table->unsignedBigInteger('departure_airport_id');
            $table->unsignedBigInteger('arrival_airport_id');
            $table->date('flight_date')->comment('Tanggal lokal di bandara keberangkatan');
            $table->timestampTz('departure_at');
            $table->timestampTz('arrival_at');
            $table->timestampTz('estimated_departure_at')->nullable();
            $table->timestampTz('estimated_arrival_at')->nullable();
            $table->integer('duration_minutes')->storedAs('(EXTRACT(EPOCH FROM (arrival_at - departure_at)) / 60)::integer');
            $table->string('dep_terminal', 10)->nullable();
            $table->string('dep_gate', 10)->nullable();
            $table->string('arr_terminal', 10)->nullable();
            $table->string('aircraft_icao', 6)->nullable();
            $table->string('status', 20)->default('scheduled');
            $table->smallInteger('delay_minutes')->default(0);
            $table->unsignedBigInteger('base_price');
            $table->unsignedSmallInteger('seats_total');
            $table->unsignedSmallInteger('seats_available');
            $table->string('source', 10)->default('airlabs');
            $table->timestampTz('last_synced_at')->nullable();
            $table->timestampsTz();

            $table->foreign('departure_airport_id')->references('airport_id')->on('airports')->restrictOnDelete();
            $table->foreign('arrival_airport_id')->references('airport_id')->on('airports')->restrictOnDelete();
            $table->unique(['flight_iata', 'flight_date']);
            $table->index(['departure_airport_id', 'arrival_airport_id', 'flight_date'], 'flights_route_date_index');
            $table->index(['airline_id', 'flight_date']);
            $table->index('departure_at');
        });

        DB::statement("ALTER TABLE flights ADD CONSTRAINT flights_status_check CHECK (status IN ('scheduled', 'active', 'landed', 'cancelled'))");
        DB::statement("ALTER TABLE flights ADD CONSTRAINT flights_source_check CHECK (source IN ('airlabs', 'proyeksi', 'manual'))");
        DB::statement('ALTER TABLE flights ADD CONSTRAINT flights_time_check CHECK (arrival_at > departure_at)');
        DB::statement('ALTER TABLE flights ADD CONSTRAINT flights_route_check CHECK (departure_airport_id <> arrival_airport_id)');
        DB::statement('ALTER TABLE flights ADD CONSTRAINT flights_price_check CHECK (base_price > 0)');
        DB::statement('ALTER TABLE flights ADD CONSTRAINT flights_seats_check CHECK (seats_total > 0 AND seats_available BETWEEN 0 AND seats_total)');
    }

    public function down(): void
    {
        Schema::dropIfExists('flights');
        Schema::dropIfExists('airlines');
    }
};
