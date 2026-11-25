<?php

namespace App\Support;

/**
 * Menentukan zona waktu IANA sebuah bandara dari negara dan kode wilayah ISO 3166-2.
 * Dipakai untuk mengubah jam lokal AirLabs (dep_time/arr_time) menjadi waktu UTC.
 */
class AirportTimezone
{
    /** @var array<string, string> */
    private const COUNTRY_TIMEZONES = [
        'Indonesia' => 'Asia/Jakarta',
        'Malaysia' => 'Asia/Kuala_Lumpur',
        'Singapore' => 'Asia/Singapore',
        'Singapura' => 'Asia/Singapore',
        'Thailand' => 'Asia/Bangkok',
        'Vietnam' => 'Asia/Ho_Chi_Minh',
        'Filipina' => 'Asia/Manila',
        'Philippines' => 'Asia/Manila',
        'Brunei Darussalam' => 'Asia/Brunei',
        'Kamboja' => 'Asia/Phnom_Penh',
        'Cambodia' => 'Asia/Phnom_Penh',
        'Laos' => 'Asia/Vientiane',
        'Myanmar' => 'Asia/Yangon',
        'Timor Leste' => 'Asia/Dili',
    ];

    /** Provinsi Indonesia yang memakai WITA (UTC+8). */
    private const WITA = ['BA', 'NB', 'NT', 'KS', 'KI', 'KU', 'SA', 'ST', 'SG', 'SN', 'SR', 'GO', 'SL', 'NU'];

    /** Provinsi Indonesia yang memakai WIT (UTC+9). */
    private const WIT = ['MA', 'MU', 'PA', 'PB', 'PT', 'PS', 'PE', 'PD', 'PP', 'ML'];

    public static function resolve(?string $country, ?string $isoRegion = null): string
    {
        $timezone = self::COUNTRY_TIMEZONES[trim((string) $country)] ?? 'Asia/Jakarta';

        if ($timezone !== 'Asia/Jakarta' || $isoRegion === null) {
            return $timezone;
        }

        $province = strtoupper((string) substr($isoRegion, 3));

        return match (true) {
            in_array($province, self::WITA, true) => 'Asia/Makassar',
            in_array($province, self::WIT, true) => 'Asia/Jayapura',
            default => 'Asia/Jakarta',
        };
    }

    /** Label singkat zona waktu, contoh "WIB" atau "UTC+8". */
    public static function label(?string $timezone): string
    {
        if ($timezone === null || $timezone === '') {
            return 'UTC';
        }

        $named = match ($timezone) {
            'Asia/Jakarta', 'Asia/Pontianak' => 'WIB',
            'Asia/Makassar' => 'WITA',
            'Asia/Jayapura' => 'WIT',
            default => null,
        };

        if ($named !== null) {
            return $named;
        }

        $offset = now($timezone)->utcOffset();
        $minutes = abs($offset) % 60;

        return 'UTC'.($offset >= 0 ? '+' : '-').intdiv(abs($offset), 60).($minutes ? ':'.str_pad((string) $minutes, 2, '0', STR_PAD_LEFT) : '');
    }
}
