<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * FUNCTION & SEQUENCE
 * - fn_jarak_km               : jarak great-circle (haversine) dua koordinat.
 * - fn_estimasi_harga_dasar   : harga dasar rute dari jarak antarbandara.
 * - fn_harga_tiket            : harga per penumpang (kelas kabin + tingkat keterisian kursi).
 * - fn_nilai_refund           : nilai pengembalian dana sesuai kebijakan pembatalan.
 * - fn_generate_booking_code  : kode booking 6 karakter yang unik.
 * - seq_ticket_number         : nomor e-tiket berurutan.
 *
 * Kode SQLSTATE berawalan "AF" dipakai untuk aturan bisnis agar mudah dikenali di Laravel.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE SEQUENCE IF NOT EXISTS seq_ticket_number START 1000000001;

CREATE OR REPLACE FUNCTION fn_jarak_km(
    lat1 double precision, lon1 double precision,
    lat2 double precision, lon2 double precision
) RETURNS numeric
LANGUAGE sql IMMUTABLE STRICT AS $$
    SELECT round((6371 * 2 * asin(sqrt(
        power(sin(radians(lat2 - lat1) / 2), 2)
        + cos(radians(lat1)) * cos(radians(lat2)) * power(sin(radians(lon2 - lon1) / 2), 2)
    )))::numeric, 1);
$$;

CREATE OR REPLACE FUNCTION fn_estimasi_harga_dasar(p_departure_airport_id bigint, p_arrival_airport_id bigint)
RETURNS bigint
LANGUAGE plpgsql STABLE AS $$
DECLARE
    v_km numeric;
BEGIN
    SELECT fn_jarak_km(d.latitude_deg, d.longitude_deg, a.latitude_deg, a.longitude_deg)
      INTO v_km
      FROM airports d, airports a
     WHERE d.airport_id = p_departure_airport_id
       AND a.airport_id = p_arrival_airport_id;

    IF v_km IS NULL THEN
        RETURN 750000;
    END IF;

    -- Tarif dasar simulasi: Rp300.000 + Rp900 per km, dibulatkan ke ribuan.
    RETURN (round((300000 + v_km * 900) / 1000) * 1000)::bigint;
END;
$$;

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
    SELECT base_price, seats_total, seats_available
      INTO v_base, v_total, v_available
      FROM flights
     WHERE id = p_flight_id;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Penerbangan tidak ditemukan.' USING ERRCODE = 'AF404';
    END IF;

    SELECT multiplier INTO v_multiplier FROM seat_classes WHERE code = p_seat_class;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Kelas kabin "%" tidak dikenal.', p_seat_class USING ERRCODE = 'AF400';
    END IF;

    -- Harga naik sampai 30% saat kursi makin penuh (tingkat keterisian 0..1).
    v_load := 1 - (v_available::numeric / v_total);

    RETURN (round(v_base * v_multiplier * (1 + 0.30 * v_load) / 1000) * 1000)::bigint;
END;
$$;

CREATE OR REPLACE FUNCTION fn_nilai_refund(p_booking_id bigint)
RETURNS bigint
LANGUAGE plpgsql STABLE AS $$
DECLARE
    v_total bigint;
    v_status varchar;
    v_departure timestamptz;
    v_hours numeric;
BEGIN
    SELECT b.total_amount, b.status, f.departure_at
      INTO v_total, v_status, v_departure
      FROM bookings b
      JOIN flights f ON f.id = b.flight_id
     WHERE b.id = p_booking_id;

    IF NOT FOUND OR v_status <> 'paid' THEN
        RETURN 0;
    END IF;

    v_hours := EXTRACT(EPOCH FROM (v_departure - now())) / 3600;

    -- Kebijakan: >= 24 jam sebelum berangkat 100%, 3-24 jam 75%, < 3 jam tidak bisa refund.
    RETURN CASE
        WHEN v_hours >= 24 THEN v_total
        WHEN v_hours >= 3 THEN (round(v_total * 0.75 / 1000) * 1000)::bigint
        ELSE 0
    END;
END;
$$;

CREATE OR REPLACE FUNCTION fn_generate_booking_code()
RETURNS char(6)
LANGUAGE plpgsql VOLATILE AS $$
DECLARE
    v_chars constant text := 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    v_code text;
BEGIN
    LOOP
        v_code := '';
        FOR i IN 1..6 LOOP
            v_code := v_code || substr(v_chars, 1 + floor(random() * length(v_chars))::int, 1);
        END LOOP;

        EXIT WHEN NOT EXISTS (SELECT 1 FROM bookings WHERE booking_code = v_code);
    END LOOP;

    RETURN v_code;
END;
$$;
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
DROP FUNCTION IF EXISTS fn_generate_booking_code();
DROP FUNCTION IF EXISTS fn_nilai_refund(bigint);
DROP FUNCTION IF EXISTS fn_harga_tiket(bigint, varchar);
DROP FUNCTION IF EXISTS fn_estimasi_harga_dasar(bigint, bigint);
DROP FUNCTION IF EXISTS fn_jarak_km(double precision, double precision, double precision, double precision);
DROP SEQUENCE IF EXISTS seq_ticket_number;
SQL);
    }
};
