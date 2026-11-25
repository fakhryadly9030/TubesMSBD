
-- ---------- Peran ----------
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'aerofind_app') THEN
        CREATE ROLE aerofind_app LOGIN PASSWORD 'ganti_password_app';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'aerofind_report') THEN
        CREATE ROLE aerofind_report LOGIN PASSWORD 'ganti_password_laporan';
    END IF;
END $$;
-- ---------- Database transaksi (tubes_msbd) ----------
GRANT CONNECT ON DATABASE tubes_msbd TO aerofind_app, aerofind_report;
GRANT USAGE ON SCHEMA public TO aerofind_app, aerofind_report;
-- Aplikasi: baca/tulis tabel, pakai sequence, jalankan function & procedure.
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO aerofind_app;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO aerofind_app;
GRANT EXECUTE ON ALL FUNCTIONS IN SCHEMA public TO aerofind_app;
GRANT EXECUTE ON ALL PROCEDURES IN SCHEMA public TO aerofind_app;
-- Buku besar saldo hanya boleh ditambah, tidak boleh diubah/dihapus (selain dijaga trigger).
REVOKE UPDATE, DELETE, TRUNCATE ON wallet_transactions, booking_status_histories FROM aerofind_app;
-- Peran laporan: hanya membaca view, tidak bisa melihat data penumpang mentah.
GRANT SELECT ON v_jadwal_penerbangan, v_laporan_penjualan_harian, v_ringkasan_dompet TO aerofind_report;
-- ---------- Database log (tubes_msbd_log) ----------
\connect tubes_msbd_log
GRANT CONNECT ON DATABASE tubes_msbd_log TO aerofind_app, aerofind_report;
GRANT USAGE ON SCHEMA public TO aerofind_app, aerofind_report;
-- Log bersifat append-only: aplikasi hanya boleh membaca dan menambah.
GRANT SELECT, INSERT ON ALL TABLES IN SCHEMA public TO aerofind_app;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO aerofind_app;
GRANT SELECT ON v_pemakaian_api_bulanan TO aerofind_report;