<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Data contoh untuk tahap UI.
 * Nanti setiap method di sini diganti query Eloquent / dataset asli;
 * struktur array dibuat mirip kolom tabel supaya blade tidak perlu banyak diubah.
 */
class DummyData
{
    public static function airports(): Collection
    {
        return collect([
            ['iata' => 'CGK', 'name' => 'Soekarno-Hatta International', 'city' => 'Jakarta', 'country' => 'Indonesia'],
            ['iata' => 'KNO', 'name' => 'Kualanamu International', 'city' => 'Medan', 'country' => 'Indonesia'],
            ['iata' => 'DPS', 'name' => 'Ngurah Rai International', 'city' => 'Denpasar', 'country' => 'Indonesia'],
            ['iata' => 'SUB', 'name' => 'Juanda International', 'city' => 'Surabaya', 'country' => 'Indonesia'],
            ['iata' => 'SIN', 'name' => 'Changi Airport', 'city' => 'Singapura', 'country' => 'Singapura'],
            ['iata' => 'KUL', 'name' => 'Kuala Lumpur International', 'city' => 'Kuala Lumpur', 'country' => 'Malaysia'],
            ['iata' => 'BKK', 'name' => 'Suvarnabhumi Airport', 'city' => 'Bangkok', 'country' => 'Thailand'],
            ['iata' => 'MNL', 'name' => 'Ninoy Aquino International', 'city' => 'Manila', 'country' => 'Filipina'],
        ])->keyBy('iata');
    }

    public static function airlines(): Collection
    {
        return collect([
            ['code' => 'GA', 'name' => 'Garuda Indonesia', 'country' => 'Indonesia', 'color' => '#0E6BA8', 'hubs' => ['CGK', 'DPS', 'SUB'], 'about' => 'Maskapai nasional Indonesia dengan layanan full service.'],
            ['code' => 'JT', 'name' => 'Lion Air', 'country' => 'Indonesia', 'color' => '#D62828', 'hubs' => ['CGK', 'KNO', 'SUB'], 'about' => 'Maskapai berbiaya rendah dengan jaringan rute domestik luas.'],
            ['code' => 'QG', 'name' => 'Citilink', 'country' => 'Indonesia', 'color' => '#2D9C4A', 'hubs' => ['CGK', 'KNO', 'DPS'], 'about' => 'Anak usaha Garuda dengan tarif ekonomis.'],
            ['code' => 'SQ', 'name' => 'Singapore Airlines', 'country' => 'Singapura', 'color' => '#1D3557', 'hubs' => ['SIN', 'CGK', 'KUL'], 'about' => 'Maskapai premium dengan hub di Changi.'],
            ['code' => 'AK', 'name' => 'AirAsia', 'country' => 'Malaysia', 'color' => '#E63946', 'hubs' => ['KUL', 'KNO', 'BKK'], 'about' => 'Maskapai berbiaya rendah terbesar di Asia Tenggara.'],
            ['code' => 'TG', 'name' => 'Thai Airways', 'country' => 'Thailand', 'color' => '#6A2C70', 'hubs' => ['BKK', 'SIN', 'CGK'], 'about' => 'Maskapai nasional Thailand.'],
        ])->keyBy('code');
    }

    /** Maskapai yang beroperasi di satu bandara. */
    public static function airlinesAt(string $iata): Collection
    {
        return self::airlines()->filter(fn ($a) => in_array($iata, $a['hubs'], true))->values();
    }

    /** Jadwal penerbangan untuk satu tanggal (deterministik, tanpa random). */
    public static function flights(?string $date = null): Collection
    {
        $date = Carbon::parse($date ?: now()->toDateString());
        $routes = [
            ['GA', 'CGK', 'DPS', '06:15', 125, 1450000],
            ['GA', 'CGK', 'SUB', '09:40', 95, 1100000],
            ['JT', 'CGK', 'KNO', '07:30', 150, 980000],
            ['JT', 'SUB', 'CGK', '13:05', 95, 890000],
            ['QG', 'KNO', 'CGK', '11:20', 150, 920000],
            ['QG', 'CGK', 'DPS', '15:45', 125, 1050000],
            ['SQ', 'CGK', 'SIN', '08:50', 115, 1850000],
            ['SQ', 'SIN', 'CGK', '18:10', 115, 1900000],
            ['AK', 'KNO', 'KUL', '10:00', 70, 640000],
            ['AK', 'KUL', 'BKK', '14:25', 130, 780000],
            ['TG', 'BKK', 'SIN', '12:35', 145, 1250000],
            ['GA', 'DPS', 'CGK', '19:20', 125, 1500000],
        ];
        $airlines = self::airlines();

        return collect($routes)->map(function ($r, $i) use ($date, $airlines) {
            [$code, $from, $to, $time, $duration, $price] = $r;
            $depart = $date->copy()->setTimeFromTimeString($time);

            return [
                'id' => $i + 1,
                'number' => $code . ' ' . (200 + $i * 7),
                'airline' => $airlines[$code],
                'from' => $from,
                'to' => $to,
                'depart' => $depart,
                'arrive' => $depart->copy()->addMinutes($duration),
                'duration' => $duration,
                'price' => $price,
                'seats_left' => 8 + (($i * 13) % 40),
                'status' => $i % 7 === 3 ? 'Delay' : 'Tepat Waktu',
            ];
        });
    }

    public static function flight(int $id, ?string $date = null): ?array
    {
        return self::flights($date)->firstWhere('id', $id);
    }

    public static function seatClasses(): array
    {
        return [
            'economy' => ['label' => 'Ekonomi', 'multiplier' => 1.0, 'perk' => 'Bagasi 20 kg'],
            'premium' => ['label' => 'Premium Ekonomi', 'multiplier' => 1.4, 'perk' => 'Bagasi 30 kg, kursi lega'],
            'business' => ['label' => 'Bisnis', 'multiplier' => 2.2, 'perk' => 'Bagasi 40 kg, lounge, makan'],
        ];
    }

    /** Transaksi contoh untuk halaman admin. */
    public static function transactions(): Collection
    {
        $flights = self::flights();
        $statuses = ['Lunas', 'Menunggu Pembayaran', 'Lunas', 'Dibatalkan', 'Lunas'];
        $names = ['Budi Santoso', 'Siti Aminah', 'Rizky Pratama', 'Dewi Lestari', 'Andi Wijaya'];

        return collect(range(0, 9))->map(function ($i) use ($flights, $statuses, $names) {
            $f = $flights[$i % $flights->count()];
            $qty = 1 + ($i % 3);

            return [
                'code' => 'AF' . str_pad((string) (1000 + $i * 17), 6, '0', STR_PAD_LEFT),
                'customer' => $names[$i % 5],
                'flight' => $f,
                'qty' => $qty,
                'total' => $f['price'] * $qty,
                'status' => $statuses[$i % 5],
                'method' => ['Transfer Bank', 'E-Wallet', 'Kartu Kredit'][$i % 3],
                'created_at' => now()->subDays($i)->setTime(9 + $i, 10),
            ];
        });
    }

    public static function rupiah(int|float $n): string
    {
        return 'Rp ' . number_format($n, 0, ',', '.');
    }
}
