<?php

use Database\Seeders\AirlineSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Harga tiket dinamis (simulasi, karena AirLabs tidak menyediakan harga):
 * fn_harga_tiket = harga dasar rute × faktor maskapai × kelas kabin × jam berangkat
 *                  × waktu pemesanan × (1 + 30% × tingkat keterisian kursi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('airlines', function (Blueprint $table) {
            $table->decimal('price_factor', 3, 2)->default(1.00)->after('logo_url');
        });

        DB::statement('ALTER TABLE airlines ADD CONSTRAINT airlines_price_factor_check CHECK (price_factor BETWEEN 0.50 AND 3.00)');

        foreach (AirlineSeeder::PRICE_FACTORS as $iata => $factor) {
            DB::table('airlines')->where('iata_code', $iata)->update(['price_factor' => $factor]);
        }

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION fn_harga_tiket(p_flight_id bigint, p_seat_class varchar)
RETURNS bigint
LANGUAGE plpgsql STABLE AS $$
DECLARE
    v_base bigint;
    v_total integer;
    v_available integer;
    v_departure timestamptz;
    v_timezone varchar;
    v_airline_factor numeric;
    v_multiplier numeric;
    v_load numeric;
    v_hour integer;
    v_days numeric;
    v_time_factor numeric;
    v_advance_factor numeric;
BEGIN
    SELECT f.base_price, f.seats_total, f.seats_available, f.departure_at, ap.timezone, al.price_factor
      INTO v_base, v_total, v_available, v_departure, v_timezone, v_airline_factor
      FROM flights f
      JOIN airlines al ON al.id = f.airline_id
      JOIN airports ap ON ap.airport_id = f.departure_airport_id
     WHERE f.id = p_flight_id;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Penerbangan tidak ditemukan.' USING ERRCODE = 'AF404';
    END IF;

    SELECT multiplier INTO v_multiplier FROM seat_classes WHERE code = p_seat_class;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Kelas kabin "%" tidak dikenal.', p_seat_class USING ERRCODE = 'AF400';
    END IF;

    -- 1) Tingkat keterisian kursi 0..1: harga naik sampai 30%.
    v_load := 1 - (v_available::numeric / v_total);

    -- 2) Jam berangkat lokal: jam sibuk (06-08 & 17-19) +10%, dini hari (00-04) -10%.
    v_hour := EXTRACT(HOUR FROM v_departure AT TIME ZONE COALESCE(v_timezone, 'Asia/Jakarta'));
    v_time_factor := CASE
        WHEN v_hour BETWEEN 6 AND 8 OR v_hour BETWEEN 17 AND 19 THEN 1.10
        WHEN v_hour < 5 THEN 0.90
        ELSE 1.00
    END;

    -- 3) Waktu pemesanan: makin dekat hari keberangkatan makin mahal.
    v_days := EXTRACT(EPOCH FROM (v_departure - now())) / 86400;
    v_advance_factor := CASE
        WHEN v_days < 1 THEN 1.25
        WHEN v_days < 3 THEN 1.15
        WHEN v_days < 7 THEN 1.05
        ELSE 1.00
    END;

    RETURN (round(
        v_base * COALESCE(v_airline_factor, 1) * v_multiplier * v_time_factor * v_advance_factor * (1 + 0.30 * v_load) / 1000
    ) * 1000)::bigint;
END;
$$;
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION fn_harga_tiket(p_flight_id bigint, p_seat_class varchar)
RETURNS bigint
LANGUAGE plpgsql STABLE AS $$
DECLARE
    v_base bigint;
    v_total integer;
    v_available integer;
    v_multiplier numeric;
    v_load numeric;
BEGIN
    SELECT base_price, seats_total, seats_available INTO v_base, v_total, v_available FROM flights WHERE id = p_flight_id;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Penerbangan tidak ditemukan.' USING ERRCODE = 'AF404';
    END IF;
    SELECT multiplier INTO v_multiplier FROM seat_classes WHERE code = p_seat_class;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Kelas kabin "%" tidak dikenal.', p_seat_class USING ERRCODE = 'AF400';
    END IF;
    v_load := 1 - (v_available::numeric / v_total);
    RETURN (round(v_base * v_multiplier * (1 + 0.30 * v_load) / 1000) * 1000)::bigint;
END;
$$;
SQL);

        DB::statement('ALTER TABLE airlines DROP CONSTRAINT IF EXISTS airlines_price_factor_check');

        Schema::table('airlines', function (Blueprint $table) {
            $table->dropColumn('price_factor');
        });
    }
};