<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * VIEW (dibaca lewat model Eloquent read-only)
 * - v_jadwal_penerbangan        : jadwal lengkap (maskapai, bandara, harga mulai, bisa dipesan).
 * - v_laporan_penjualan_harian  : pendapatan per hari per maskapai untuk admin.
 * - v_ringkasan_dompet          : total isi/bayar/refund per pengguna + rekonsiliasi saldo.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW v_jadwal_penerbangan AS
SELECT
    f.id,
    f.flight_iata,
    f.flight_number,
    f.flight_date,
    al.id               AS airline_id,
    al.iata_code        AS airline_iata,
    al.name             AS airline_name,
    al.logo_url         AS airline_logo,
    f.departure_airport_id,
    dep.iata_code       AS dep_iata,
    dep.name            AS dep_name,
    dep.municipality    AS dep_city,
    dep.timezone        AS dep_timezone,
    f.arrival_airport_id,
    arr.iata_code       AS arr_iata,
    arr.name            AS arr_name,
    arr.municipality    AS arr_city,
    arr.timezone        AS arr_timezone,
    f.departure_at,
    f.arrival_at,
    f.estimated_departure_at,
    f.estimated_arrival_at,
    f.duration_minutes,
    f.dep_terminal,
    f.dep_gate,
    f.arr_terminal,
    f.aircraft_icao,
    f.status,
    f.delay_minutes,
    f.seats_total,
    f.seats_available,
    f.source,
    f.last_synced_at,
    fn_harga_tiket(f.id, 'economy') AS harga_mulai,
    (f.status = 'scheduled' AND f.departure_at > now() + interval '1 hour' AND f.seats_available > 0) AS bisa_dipesan
FROM flights f
JOIN airlines al ON al.id = f.airline_id
JOIN airports dep ON dep.airport_id = f.departure_airport_id
JOIN airports arr ON arr.airport_id = f.arrival_airport_id;

CREATE OR REPLACE VIEW v_laporan_penjualan_harian AS
SELECT
    (b.paid_at AT TIME ZONE 'Asia/Jakarta')::date AS tanggal,
    al.iata_code                                  AS airline_iata,
    al.name                                       AS airline_name,
    count(*)                                      AS jumlah_pesanan,
    sum(b.passenger_count)                        AS jumlah_penumpang,
    sum(b.total_amount)                           AS pendapatan
FROM bookings b
JOIN flights f ON f.id = b.flight_id
JOIN airlines al ON al.id = f.airline_id
WHERE b.status = 'paid'
GROUP BY 1, 2, 3;

CREATE OR REPLACE VIEW v_ringkasan_dompet AS
SELECT
    u.id                                                                           AS user_id,
    u.name,
    u.email,
    u.balance                                                                      AS saldo,
    COALESCE(sum(t.amount) FILTER (WHERE t.type IN ('opening', 'topup')), 0)      AS total_isi,
    COALESCE(sum(t.amount) FILTER (WHERE t.type = 'payment'), 0)                   AS total_bayar,
    COALESCE(sum(t.amount) FILTER (WHERE t.type = 'refund'), 0)                    AS total_refund,
    count(t.id)                                                                    AS jumlah_mutasi,
    u.balance = COALESCE(sum(CASE WHEN t.type = 'payment' THEN -t.amount ELSE t.amount END), 0) AS saldo_cocok
FROM users u
LEFT JOIN wallet_transactions t ON t.user_id = u.id
GROUP BY u.id, u.name, u.email, u.balance;
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
DROP VIEW IF EXISTS v_ringkasan_dompet;
DROP VIEW IF EXISTS v_laporan_penjualan_harian;
DROP VIEW IF EXISTS v_jadwal_penerbangan;
SQL);
    }
};
