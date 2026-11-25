<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * TRIGGER
 * - trg_bookings_before_insert  : validasi penerbangan & kursi, isi kode booking, harga, batas bayar.
 * - trg_bookings_status_guard   : hanya izinkan perubahan status yang sah (state machine).
 * - trg_bookings_seats          : tahan kursi saat pesan, kembalikan saat batal/kedaluwarsa.
 * - trg_bookings_history        : catat setiap perubahan status ke booking_status_histories.
 * - trg_wallet_transactions_apply     : hitung saldo sebelum/sesudah dan perbarui users.balance.
 * - trg_wallet_transactions_immutable : mutasi saldo tidak boleh diubah/dihapus.
 * - trg_users_balance_guard           : saldo hanya boleh berubah lewat buku besar.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
-- ---------------------------------------------------------------- bookings
CREATE OR REPLACE FUNCTION fn_trg_bookings_before_insert()
RETURNS trigger
LANGUAGE plpgsql AS $$
DECLARE
    v_flight flights%ROWTYPE;
BEGIN
    -- Kunci baris penerbangan agar dua pemesanan bersamaan tidak berebut kursi yang sama.
    SELECT * INTO v_flight FROM flights WHERE id = NEW.flight_id FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Penerbangan tidak ditemukan.' USING ERRCODE = 'AF404';
    END IF;

    IF v_flight.status <> 'scheduled' OR v_flight.departure_at <= now() + interval '1 hour' THEN
        RAISE EXCEPTION 'Penerbangan % sudah tidak bisa dipesan.', v_flight.flight_iata USING ERRCODE = 'AF010';
    END IF;

    IF v_flight.seats_available < NEW.passenger_count THEN
        RAISE EXCEPTION 'Kursi tidak cukup. Sisa % kursi.', v_flight.seats_available USING ERRCODE = 'AF011';
    END IF;

    NEW.booking_code  := COALESCE(NEW.booking_code, fn_generate_booking_code());
    NEW.price_per_pax := fn_harga_tiket(NEW.flight_id, NEW.seat_class);
    NEW.status        := 'pending';
    NEW.expires_at    := COALESCE(NEW.expires_at, now() + interval '15 minutes');
    NEW.created_at    := COALESCE(NEW.created_at, now());
    NEW.updated_at    := COALESCE(NEW.updated_at, now());

    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION fn_trg_bookings_status_guard()
RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
    IF NEW.status IS DISTINCT FROM OLD.status AND NOT (
           (OLD.status = 'pending' AND NEW.status IN ('paid', 'cancelled', 'expired'))
        OR (OLD.status = 'paid' AND NEW.status = 'cancelled')
    ) THEN
        RAISE EXCEPTION 'Status pesanan % tidak bisa diubah dari % ke %.', OLD.booking_code, OLD.status, NEW.status
            USING ERRCODE = 'AF020';
    END IF;

    IF NEW.passenger_count <> OLD.passenger_count OR NEW.flight_id <> OLD.flight_id THEN
        RAISE EXCEPTION 'Penerbangan dan jumlah penumpang tidak bisa diubah setelah pesanan dibuat.' USING ERRCODE = 'AF021';
    END IF;

    NEW.updated_at := now();

    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION fn_trg_bookings_seats()
RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        UPDATE flights
           SET seats_available = seats_available - NEW.passenger_count, updated_at = now()
         WHERE id = NEW.flight_id;
    ELSIF OLD.status IN ('pending', 'paid') AND NEW.status IN ('cancelled', 'expired') THEN
        UPDATE flights
           SET seats_available = seats_available + NEW.passenger_count, updated_at = now()
         WHERE id = NEW.flight_id;
    END IF;

    RETURN NULL;
END;
$$;

CREATE OR REPLACE FUNCTION fn_trg_bookings_history()
RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        INSERT INTO booking_status_histories (booking_id, old_status, new_status, changed_at)
        VALUES (NEW.id, NULL, NEW.status, now());
    ELSIF NEW.status IS DISTINCT FROM OLD.status THEN
        INSERT INTO booking_status_histories (booking_id, old_status, new_status, changed_at)
        VALUES (NEW.id, OLD.status, NEW.status, now());
    END IF;

    RETURN NULL;
END;
$$;

DROP TRIGGER IF EXISTS trg_bookings_before_insert ON bookings;
CREATE TRIGGER trg_bookings_before_insert
    BEFORE INSERT ON bookings
    FOR EACH ROW EXECUTE FUNCTION fn_trg_bookings_before_insert();

DROP TRIGGER IF EXISTS trg_bookings_status_guard ON bookings;
CREATE TRIGGER trg_bookings_status_guard
    BEFORE UPDATE ON bookings
    FOR EACH ROW EXECUTE FUNCTION fn_trg_bookings_status_guard();

DROP TRIGGER IF EXISTS trg_bookings_seats ON bookings;
CREATE TRIGGER trg_bookings_seats
    AFTER INSERT OR UPDATE OF status ON bookings
    FOR EACH ROW EXECUTE FUNCTION fn_trg_bookings_seats();

DROP TRIGGER IF EXISTS trg_bookings_history ON bookings;
CREATE TRIGGER trg_bookings_history
    AFTER INSERT OR UPDATE OF status ON bookings
    FOR EACH ROW EXECUTE FUNCTION fn_trg_bookings_history();

-- ------------------------------------------------------- wallet / saldo
CREATE OR REPLACE FUNCTION fn_trg_wallet_transactions_apply()
RETURNS trigger
LANGUAGE plpgsql AS $$
DECLARE
    v_balance bigint;
BEGIN
    -- Kunci baris pengguna supaya dua transaksi saldo tidak saling menimpa.
    SELECT balance INTO v_balance FROM users WHERE id = NEW.user_id FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Pengguna tidak ditemukan.' USING ERRCODE = 'AF404';
    END IF;

    NEW.balance_before := v_balance;

    IF NEW.type = 'payment' THEN
        IF v_balance < NEW.amount THEN
            RAISE EXCEPTION 'Saldo tidak cukup. Saldo kamu Rp%, dibutuhkan Rp%.',
                replace(to_char(v_balance, 'FM999,999,999,990'), ',', '.'),
                replace(to_char(NEW.amount, 'FM999,999,999,990'), ',', '.')
                USING ERRCODE = 'AF001';
        END IF;
        NEW.balance_after := v_balance - NEW.amount;
    ELSE
        NEW.balance_after := v_balance + NEW.amount;
    END IF;

    UPDATE users SET balance = NEW.balance_after, updated_at = now() WHERE id = NEW.user_id;

    NEW.created_at := COALESCE(NEW.created_at, now());

    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION fn_trg_wallet_transactions_immutable()
RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
    RAISE EXCEPTION 'Mutasi saldo tidak boleh diubah atau dihapus.' USING ERRCODE = 'AF030';
END;
$$;

CREATE OR REPLACE FUNCTION fn_trg_users_balance_guard()
RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
    -- pg_trigger_depth() = 1 berarti perubahan langsung dari aplikasi, bukan dari trigger buku besar.
    IF TG_OP = 'INSERT' AND NEW.balance <> 0 THEN
        RAISE EXCEPTION 'Saldo awal pengguna baru harus 0.' USING ERRCODE = 'AF031';
    END IF;

    IF TG_OP = 'UPDATE' AND NEW.balance IS DISTINCT FROM OLD.balance AND pg_trigger_depth() < 2 THEN
        RAISE EXCEPTION 'Saldo hanya bisa berubah lewat mutasi saldo (wallet_transactions).' USING ERRCODE = 'AF031';
    END IF;

    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_wallet_transactions_apply ON wallet_transactions;
CREATE TRIGGER trg_wallet_transactions_apply
    BEFORE INSERT ON wallet_transactions
    FOR EACH ROW EXECUTE FUNCTION fn_trg_wallet_transactions_apply();

DROP TRIGGER IF EXISTS trg_wallet_transactions_immutable ON wallet_transactions;
CREATE TRIGGER trg_wallet_transactions_immutable
    BEFORE UPDATE OR DELETE ON wallet_transactions
    FOR EACH ROW EXECUTE FUNCTION fn_trg_wallet_transactions_immutable();

DROP TRIGGER IF EXISTS trg_users_balance_guard ON users;
CREATE TRIGGER trg_users_balance_guard
    BEFORE INSERT OR UPDATE OF balance ON users
    FOR EACH ROW EXECUTE FUNCTION fn_trg_users_balance_guard();
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
DROP TRIGGER IF EXISTS trg_users_balance_guard ON users;
DROP TRIGGER IF EXISTS trg_wallet_transactions_immutable ON wallet_transactions;
DROP TRIGGER IF EXISTS trg_wallet_transactions_apply ON wallet_transactions;
DROP TRIGGER IF EXISTS trg_bookings_history ON bookings;
DROP TRIGGER IF EXISTS trg_bookings_seats ON bookings;
DROP TRIGGER IF EXISTS trg_bookings_status_guard ON bookings;
DROP TRIGGER IF EXISTS trg_bookings_before_insert ON bookings;
DROP FUNCTION IF EXISTS fn_trg_users_balance_guard();
DROP FUNCTION IF EXISTS fn_trg_wallet_transactions_immutable();
DROP FUNCTION IF EXISTS fn_trg_wallet_transactions_apply();
DROP FUNCTION IF EXISTS fn_trg_bookings_history();
DROP FUNCTION IF EXISTS fn_trg_bookings_seats();
DROP FUNCTION IF EXISTS fn_trg_bookings_status_guard();
DROP FUNCTION IF EXISTS fn_trg_bookings_before_insert();
SQL);
    }
};
