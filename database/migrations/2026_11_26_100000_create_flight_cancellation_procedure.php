<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * STORED PROCEDURE sp_batalkan_penerbangan: penerbangan dibatalkan maskapai/admin.
 * Semua pesanan aktif ikut dibatalkan; pesanan lunas mendapat refund penuh ke saldo
 * (bukan kebijakan 100/75/0 karena pembatalan bukan dari penumpang).
 * Kursi dikembalikan otomatis oleh trigger trg_bookings_seats.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE PROCEDURE sp_batalkan_penerbangan(p_flight_id bigint, INOUT p_refunded integer DEFAULT 0)
LANGUAGE plpgsql AS $$
DECLARE
    v_booking record;
BEGIN
    UPDATE flights SET status = 'cancelled', updated_at = now() WHERE id = p_flight_id;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Penerbangan tidak ditemukan.' USING ERRCODE = 'AF404';
    END IF;

    p_refunded := 0;

    FOR v_booking IN
        SELECT id, user_id, booking_code, status, total_amount
          FROM bookings
         WHERE flight_id = p_flight_id AND status IN ('pending', 'paid')
         ORDER BY id
           FOR UPDATE
    LOOP
        IF v_booking.status = 'paid' THEN
            INSERT INTO wallet_transactions (user_id, type, amount, booking_id, description)
            VALUES (v_booking.user_id, 'refund', v_booking.total_amount, v_booking.id,
                    'Refund penuh, penerbangan dibatalkan (' || v_booking.booking_code || ')');
            p_refunded := p_refunded + 1;
        END IF;

        UPDATE bookings SET status = 'cancelled', cancelled_at = now() WHERE id = v_booking.id;
    END LOOP;
END;
$$;
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_batalkan_penerbangan(bigint, integer)');
    }
};