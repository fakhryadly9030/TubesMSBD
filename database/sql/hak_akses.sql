sql
-- =====================================================================
-- DCL: hak akses tiga lapis untuk dua database AeroFind (materi Pertemuan 11).
--   Lapis 1  pemilik      : postgres. Memiliki tabel, menjalankan migrasi dan backup.
--                           Tidak dipakai aplikasi sehari-hari.
--   Lapis 2  peran fungsi : aerofind_rw (baca/tulis), aerofind_baca_laporan (baca view).
--                           NOLOGIN, hanya kumpulan hak.
--   Lapis 3  peran login  : aerofind_app (aplikasi web), aerofind_report (laporan/analis).
--                           Meminjam hak dari lapis 2. Tidak ada yang BYPASSRLS.
--
-- Jalankan sebagai superuser SETELAH php artisan migrate:
--   psql -h 127.0.0.1 -p 5433 -U postgres -d tubes_msbd -f database/sql/hak_akses.sql
-- Ganti password contoh di bawah sebelum dipakai. Agar aplikasi memakai peran ini,
-- isi DB_USERNAME=aerofind_app dan DB_PASSWORD di .env (migrasi tetap memakai postgres).
-- =====================================================================

-- ---------- Lapis 2 dan 3: peran ----------
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'aerofind_rw') THEN
        CREATE ROLE aerofind_rw NOLOGIN;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'aerofind_baca_laporan') THEN
        CREATE ROLE aerofind_baca_laporan NOLOGIN;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'aerofind_app') THEN
        CREATE ROLE aerofind_app LOGIN PASSWORD 'ganti_password_app';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'aerofind_report') THEN
        CREATE ROLE aerofind_report LOGIN PASSWORD 'ganti_password_laporan';
    END IF;
END $$;

ALTER ROLE aerofind_app NOSUPERUSER NOBYPASSRLS NOCREATEDB NOCREATEROLE;
ALTER ROLE aerofind_report NOSUPERUSER NOBYPASSRLS NOCREATEDB NOCREATEROLE;
GRANT aerofind_rw TO aerofind_app;
GRANT aerofind_baca_laporan TO aerofind_report;

-- ---------- Database transaksi (tubes_msbd) ----------
REVOKE ALL ON DATABASE tubes_msbd FROM PUBLIC;
GRANT CONNECT ON DATABASE tubes_msbd TO aerofind_rw, aerofind_baca_laporan;
REVOKE CREATE ON SCHEMA public FROM PUBLIC;
GRANT USAGE ON SCHEMA public TO aerofind_rw, aerofind_baca_laporan;

-- Aplikasi: baca/tulis tabel, pakai sequence, jalankan function dan procedure.
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO aerofind_rw;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO aerofind_rw;
GRANT EXECUTE ON ALL FUNCTIONS IN SCHEMA public TO aerofind_rw;
GRANT EXECUTE ON ALL PROCEDURES IN SCHEMA public TO aerofind_rw;

-- Tabel baru dari migrasi berikutnya otomatis ikut.
ALTER DEFAULT PRIVILEGES FOR ROLE postgres IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO aerofind_rw;
ALTER DEFAULT PRIVILEGES FOR ROLE postgres IN SCHEMA public GRANT USAGE, SELECT ON SEQUENCES TO aerofind_rw;

-- Buku besar saldo dan riwayat status hanya boleh ditambah (append-only).
REVOKE UPDATE, DELETE, TRUNCATE ON wallet_transactions, booking_status_histories FROM aerofind_rw;
-- Struktur referensi tidak boleh dihapus aplikasi.
REVOKE DELETE, TRUNCATE ON countries, seat_classes, payment_methods, airports FROM aerofind_rw;

-- Peran laporan: hanya view, termasuk data penumpang yang sudah disamarkan.
GRANT SELECT ON v_jadwal_penerbangan, v_laporan_penjualan_harian, v_ringkasan_dompet, v_penumpang_samar
    TO aerofind_baca_laporan;

-- ---------- Database log (tubes_msbd_log) ----------
\connect tubes_msbd_log
REVOKE ALL ON DATABASE tubes_msbd_log FROM PUBLIC;
GRANT CONNECT ON DATABASE tubes_msbd_log TO aerofind_rw, aerofind_baca_laporan;
REVOKE CREATE ON SCHEMA public FROM PUBLIC;
GRANT USAGE ON SCHEMA public TO aerofind_rw, aerofind_baca_laporan;

-- Log bersifat append-only: aplikasi hanya boleh membaca dan menambah.
GRANT SELECT, INSERT ON ALL TABLES IN SCHEMA public TO aerofind_rw;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO aerofind_rw;
GRANT SELECT ON v_pemakaian_api_bulanan TO aerofind_baca_laporan;