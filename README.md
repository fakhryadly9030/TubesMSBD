# AeroFind – Pencarian Bandara dan Pemesanan Tiket ASEAN

Aplikasi Laravel untuk mencari bandara se-ASEAN berbasis data semantik, lalu melihat jadwal, memesan tiket, dan membayar dengan saldo dompet.
Aturan yang menyangkut uang dan kursi dijalankan di PostgreSQL (function, procedure, trigger, view, Row-Level Security).

## Komponen
- **Aplikasi**: Laravel 13 (PHP 8.4.1 atau lebih baru), Eloquent ORM.
- **PostgreSQL** (port 5433): `tubes_msbd` untuk data transaksi dan `tubes_msbd_log` untuk log *append-only*.
- **File RDF**: `semantic-data/` (`airports.ttl`, `regions.ttl`, `links.ttl`, `dbpedia-all.ttl`), dibuat oleh `export_airports_to_ttl.php` dan `export_regions_to_ttl.php`.
- **SPARQL endpoint sendiri**: Apache Jena Fuseki, dataset `aerofind_msbd` (sumber data bandara dan wilayah untuk pencarian dan chatbot).
- **Jadwal penerbangan**: API AirLabs, disimpan di tabel `flights`.
- **Layanan lain**: OpenStreetMap (Leaflet). Redis dan MongoDB tidak dipakai.

## Menjalankan aplikasi
```
composer install
npm install
npm run build
copy .env.example .env
php artisan key:generate
docker compose up -d pgsql
php artisan aerofind:create-databases --test
php artisan migrate
php artisan db:seed
```
Seeder membuat 68 maskapai dan akun admin `admin@aerofind.test` (password `admin12345`, segera ganti).

Pasang hak akses tiga lapis setelah migrasi:
```
Get-Content database/sql/hak_akses.sql -Raw | docker exec -i tubesmsbd-pgsql-1 psql -U postgres -d tubes_msbd
```
(PowerShell. Di CMD, Git Bash, atau Linux: `docker exec -i tubesmsbd-pgsql-1 psql -U postgres -d tubes_msbd < database/sql/hak_akses.sql`.)

Ambil jadwal lalu jalankan:
```
php artisan airlabs:sync CGK
php artisan schedule:work
php artisan serve
```
Jalankan `schedule:work` di terminal terpisah, lalu buka http://127.0.0.1:8000. Uji otomatis: `php artisan test`.

## Menjalankan Fuseki
Pilih satu cara. Jangan jalankan keduanya sekaligus karena memakai port 3030.

**Lokal (Java 17+)**
```
.\fuseki-server.bat
```
Buka http://localhost:3030, **manage > new dataset**, nama `aerofind_msbd` (tanpa spasi), tipe **Persistent (TDB2)**.

**Docker**
```
docker compose up -d fuseki
```
Masuk dengan user `admin` dan password `FUSEKI_ADMIN_PASSWORD` (bawaan `admin`). Compose membuat dataset `airports`, jadi isi `FUSEKI_DATASET=airports`.

Lalu **add data** pada dataset dan unggah keempat berkas di `semantic-data/`.

## Konfigurasi `.env`
`.env.example` bawaan memakai SQLite, ganti menjadi PostgreSQL:
```
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5433
DB_DATABASE=tubes_msbd
DB_LOG_DATABASE=tubes_msbd_log
DB_USERNAME=postgres
DB_PASSWORD=...

AIRLABS_API_KEY=...
AIRLABS_SYNC_AIRPORTS=CGK,DPS,SIN,KUL

FUSEKI_BASE_URL=http://localhost:3030
FUSEKI_DATASET=aerofind_msbd
FUSEKI_QUERY_PATH=/query
```
Jika Fuseki mati, aplikasi memakai `database/data/dataset_bandara_tubes.json` sebagai cadangan.

## Backup
```
docker exec tubesmsbd-pgsql-1 pg_dump -U postgres -Fc -f /tmp/tubes_msbd.dump tubes_msbd
docker cp tubesmsbd-pgsql-1:/tmp/tubes_msbd.dump backup/
```
Lakukan juga untuk `tubes_msbd_log`, dan `pg_dumpall --globals-only` untuk peran. Restore dengan `pg_restore --exit-on-error` ke database baru.