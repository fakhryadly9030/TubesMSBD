@props(['status'])
@php
    $map = [
        'Lunas' => 'bg-emerald-100 text-emerald-700',
        'Menunggu Pembayaran' => 'bg-amber-100 text-amber-700',
        'Dibatalkan' => 'bg-rose-100 text-rose-700',
        'Tepat Waktu' => 'bg-sky-100 text-sky-700',
        'Delay' => 'bg-orange-100 text-orange-700',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-block text-xs font-bold px-3 py-1 rounded-full ' . ($map[$status] ?? 'bg-slate-100 text-slate-600')]) }}>{{ $status }}</span>
