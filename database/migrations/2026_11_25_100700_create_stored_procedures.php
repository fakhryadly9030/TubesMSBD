<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * STORED PROCEDURE (dipanggil Laravel dengan CALL di dalam transaksi)
 * - sp_konfirmasi_topup       : top up berhasil -> saldo bertambah lewat buku besar.
 * - sp_bayar_booking          : potong saldo, ubah status lunas, terbitkan nomor e-tiket.
 * - sp_batal_booking          : batalkan pesanan, refund sesuai fn_nilai_refund.
 * - sp_kadaluarsakan_pesanan  : tandai pesanan & top up yang lewat batas bayar.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE PROCEDURE sp_konfirmasi_topup(p_topup_id bigint, p_user_id bigint)
LANGUAGE plpgsql AS $$
DECLARE
    v_topup wallet_topups%ROWTYPE;
    v_method_label varchar;
BEGIN
    SELECT * INTO v_topup FROM wallet_topups WHERE id = p_topup_id FOR UPDATE;

    IF NOT FOUND OR v_topup.user_id <> p_user_id THEN
        RAISE EXCEPTION 'Top up tidak ditemukan.' USING ERRCODE = 'AF404';
    END IF;

    IF v_topup.status <> 'pending' THEN
        RAISE EXCEPTION 'Top up % sudah berstatus %.', v_topup.reference, v_topup.status USING ERRCODE = 'AF020';
    END IF;

    IF v_topup.expires_at < now() THEN
        RAISE EXCEPTION 'Batas waktu pembayaran top up % sudah lewat.', v_topup.reference USING ERRCODE = 'AF004';
    END IF;

    SELECT label INTO v_method_label FROM payment_methods WHERE code = v_topup.method;

    INSERT INTO wallet_transactions (user_id, type, amount, topup_id, description)
    VALUES (v_topup.user_id, 'topup', v_topup.amount, v_topup.id,
            'Isi saldo ' || v_topup.reference || ' via ' || v_method_label);

    UPDATE wallet_topups SET status = 'success', paid_at = now(), updated_at = now() WHERE id = v_topup.id;
END;
$$;

CREATE OR REPLACE PROCEDURE sp_bayar_booking(p_booking_id bigint, p_user_id bigint)
LANGUAGE plpgsql AS $$
DECLARE
    v_booking bookings%ROWTYPE;
    v_flight_iata varchar;
    v_passenger record;
BEGIN
    SELECT * INTO v_booking FROM bookings WHERE id = p_booking_id FOR UPDATE;

    IF NOT FOUND OR v_booking.user_id <> p_user_id THEN
        RAISE EXCEPTION 'Pesanan tidak ditemukan.' USING ERRCODE = 'AF404';
    END IF;

    IF v_booking.status <> 'pending' THEN
        RAISE EXCEPTION 'Pesanan % sudah berstatus %.', v_booking.booking_code, v_booking.status USING ERRCODE = 'AF020';
    END IF;

    IF v_booking.expires_at < now() THEN
        RAISE EXCEPTION 'Batas waktu pembayaran pesanan % sudah habis.', v_booking.booking_code USING ERRCODE = 'AF004';
    END IF;

    SELECT flight_iata INTO v_flight_iata FROM flights WHERE id = v_booking.flight_id;

    -- Trigger buku besar akan menolak bila saldo kurang (SQLSTATE AF001).
    INSERT INTO wallet_transactions (user_id, type, amount, booking_id, description)
    VALUES (v_booking.user_id, 'payment', v_booking.total_amount, v_booking.id,
            'Pembayaran tiket ' || v_booking.booking_code || ' (' || v_flight_iata || ')');

    UPDATE bookings SET status = 'paid', paid_at = now() WHERE id = v_booking.id;

    FOR v_passenger IN
        SELECT id FROM booking_passengers WHERE booking_id = v_booking.id AND ticket_number IS NULL ORDER BY id
    LOOP
        UPDATE booking_passengers
           SET ticket_number = 'AF' || nextval('seq_ticket_number'), updated_at = now()
         WHERE id = v_passenger.id;
    END LOOP;
END;
$$;

CREATE OR REPLACE PROCEDURE sp_batal_booking(p_booking_id bigint, p_user_id bigint)
LANGUAGE plpgsql AS $$
DECLARE
    v_booking bookings%ROWTYPE;
    v_refund bigint;
BEGIN
    SELECT * INTO v_booking FROM bookings WHERE id = p_booking_id FOR UPDATE;

    IF NOT FOUND OR v_booking.user_id <> p_user_id THEN
        RAISE EXCEPTION 'Pesanan tidak ditemukan.' USING ERRCODE = 'AF404';
    END IF;

    IF v_booking.status NOT IN ('pending', 'paid') THEN
        RAISE EXCEPTION 'Pesanan % sudah berstatus %.', v_booking.booking_code, v_booking.status USING ERRCODE = 'AF020';
    END IF;

    IF v_booking.status = 'paid' THEN
        v_refund := fn_nilai_refund(v_booking.id);

        IF v_refund = 0 THEN
            RAISE EXCEPTION 'Tiket lunas hanya bisa dibatalkan paling lambat 3 jam sebelum keberangkatan.' USING ERRCODE = 'AF012';
        END IF;

        INSERT INTO wallet_transactions (user_id, type, amount, booking_id, description)
        VALUES (v_booking.user_id, 'refund', v_refund, v_booking.id,
                'Refund pembatalan tiket ' || v_booking.booking_code);
    END IF;

    UPDATE bookings SET status = 'cancelled', cancelled_at = now() WHERE id = v_booking.id;
END;
$$;

CREATE OR REPLACE PROCEDURE sp_kadaluarsakan_pesanan(
    INOUT p_expired_bookings integer DEFAULT 0,
    INOUT p_expired_topups integer DEFAULT 0
)
LANGUAGE plpgsql AS $$
BEGIN
    UPDATE bookings SET status = 'expired' WHERE status = 'pending' AND expires_at < now();
    GET DIAGNOSTICS p_expired_bookings = ROW_COUNT;

    UPDATE wallet_topups SET status = 'expired', updated_at = now() WHERE status = 'pending' AND expires_at < now();
    GET DIAGNOSTICS p_expired_topups = ROW_COUNT;
END;
$$;
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
DROP PROCEDURE IF EXISTS sp_kadaluarsakan_pesanan(integer, integer);
DROP PROCEDURE IF EXISTS sp_batal_booking(bigint, bigint);
DROP PROCEDURE IF EXISTS sp_bayar_booking(bigint, bigint);
DROP PROCEDURE IF EXISTS sp_konfirmasi_topup(bigint, bigint);
SQL);
    }
};
