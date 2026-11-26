<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * ROW-LEVEL SECURITY: penumpang hanya bisa melihat dan menulis pesanan, data penumpang,
 * top up, dan mutasi saldo miliknya sendiri; admin dan proses sistem melihat semuanya.
 *
 * Konteks diisi aplikasi di awal setiap request (middleware SetDatabaseContext) atau
 * saat perintah artisan/scheduler berjalan:
 *   app.user_id = id pengguna login,  app.peran = anonim | pengguna | admin | sistem.
 *
 * FORCE ROW LEVEL SECURITY membuat pemilik tabel ikut tersaring. Superuser (dipakai
 * migrasi dan backup) tetap dikecualikan oleh PostgreSQL.
 */
return new class extends Migration
{
    /** Tabel yang punya kolom user_id langsung. */
    private const OWNED_TABLES = ['bookings', 'wallet_topups', 'wallet_transactions'];

    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION fn_konteks_user() RETURNS bigint
LANGUAGE sql STABLE AS $$ SELECT nullif(current_setting('app.user_id', true), '')::bigint $$;

CREATE OR REPLACE FUNCTION fn_konteks_peran() RETURNS text
LANGUAGE sql STABLE AS $$ SELECT coalesce(nullif(current_setting('app.peran', true), ''), 'anonim') $$;
SQL);

        foreach (self::OWNED_TABLES as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement("CREATE POLICY pol_{$table}_pemilik ON {$table}
                USING (user_id = fn_konteks_user())
                WITH CHECK (user_id = fn_konteks_user())");
            DB::statement("CREATE POLICY pol_{$table}_staf ON {$table}
                USING (fn_konteks_peran() IN ('admin', 'sistem'))
                WITH CHECK (fn_konteks_peran() IN ('admin', 'sistem'))");
        }

        // Data penumpang mengikuti pesanannya: terlihat hanya bila pesanan induknya terlihat.
        DB::statement('ALTER TABLE booking_passengers ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE booking_passengers FORCE ROW LEVEL SECURITY');
        DB::statement('CREATE POLICY pol_booking_passengers_ikut_pesanan ON booking_passengers
            USING (EXISTS (SELECT 1 FROM bookings b WHERE b.id = booking_id))
            WITH CHECK (EXISTS (SELECT 1 FROM bookings b WHERE b.id = booking_id))');

        // Tampilan tersamar untuk peran laporan: nama dan nomor identitas tidak pernah keluar utuh.
        DB::statement(<<<'SQL'
CREATE VIEW v_penumpang_samar WITH (security_barrier = true) AS
SELECT bp.id,
       b.booking_code,
       b.flight_id,
       b.seat_class,
       b.status,
       left(bp.full_name, 1) || repeat('*', greatest(length(bp.full_name) - 1, 1)) AS nama_samar,
       repeat('x', greatest(length(bp.id_number) - 4, 0)) || right(bp.id_number, 4) AS identitas_samar,
       b.created_at
  FROM booking_passengers bp
  JOIN bookings b ON b.id = bp.booking_id
SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_penumpang_samar');
        DB::statement('DROP POLICY IF EXISTS pol_booking_passengers_ikut_pesanan ON booking_passengers');
        DB::statement('ALTER TABLE booking_passengers NO FORCE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE booking_passengers DISABLE ROW LEVEL SECURITY');

        foreach (self::OWNED_TABLES as $table) {
            DB::statement("DROP POLICY IF EXISTS pol_{$table}_pemilik ON {$table}");
            DB::statement("DROP POLICY IF EXISTS pol_{$table}_staf ON {$table}");
            DB::statement("ALTER TABLE {$table} NO FORCE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} DISABLE ROW LEVEL SECURITY");
        }

        DB::unprepared('DROP FUNCTION IF EXISTS fn_konteks_user(); DROP FUNCTION IF EXISTS fn_konteks_peran();');
    }
};