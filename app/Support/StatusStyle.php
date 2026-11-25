<?php

namespace App\Support;

/** Warna badge status (dipakai komponen Blade dan skrip status real-time). */
class StatusStyle
{
    public const BASE = 'inline-block text-xs font-bold px-3 py-1 rounded-full';

    /** @var array<string, string> */
    public const CLASSES = [
        'paid' => 'bg-emerald-100 text-emerald-700',
        'success' => 'bg-emerald-100 text-emerald-700',
        'landed' => 'bg-emerald-100 text-emerald-700',
        'pending' => 'bg-amber-100 text-amber-700',
        'cancelled' => 'bg-rose-100 text-rose-700',
        'expired' => 'bg-rose-100 text-rose-700',
        'scheduled' => 'bg-sky-100 text-sky-700',
        'delayed' => 'bg-orange-100 text-orange-700',
        'active' => 'bg-indigo-100 text-indigo-700',
        'unknown' => 'bg-slate-100 text-slate-600',
    ];

    public static function classes(?string $status): string
    {
        return self::BASE.' '.(self::CLASSES[$status] ?? self::CLASSES['unknown']);
    }
}
