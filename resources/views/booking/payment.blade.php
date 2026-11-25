@extends('layouts.app')
@section('title', 'Pembayaran | AeroFind')

@section('content')
@php
    $flight = $booking->schedule;
    $balance = auth()->user()->fresh()->balance;
    $isEnough = $balance >= $booking->total_amount;
    $shortage = max(0, $booking->total_amount - $balance);
    $topupAmount = max(\App\Services\WalletService::MIN_TOPUP, (int) ceil($shortage / 10000) * 10000);
@endphp
<h1 class="text-3xl font-bold text-[#7FA8D6] mb-1">Pembayaran</h1>
<p class="text-slate-600 mb-6">Kode pesanan <span class="font-bold text-slate-800 tracking-widest">{{ $booking->booking_code }}</span>
    &middot; selesaikan dalam <span class="font-bold text-rose-600" data-countdown="{{ $booking->expires_at->toIso8601String() }}">--:--</span></p>

<div class="grid lg:grid-cols-3 gap-6">
    <form method="POST" action="{{ route('booking.pay', $booking->booking_code) }}" class="lg:col-span-2 space-y-4">
        @csrf
        <h2 class="text-xl font-bold text-slate-700">Bayar dengan saldo AeroFind</h2>
        <div class="bg-white/80 rounded-2xl border-2 border-white shadow-md p-5 space-y-2">
            <div class="flex justify-between text-slate-600"><span>Saldo kamu</span><span class="font-bold text-slate-800">{{ \App\Support\Format::rupiah($balance) }}</span></div>
            <div class="flex justify-between text-slate-600"><span>Total pesanan</span><span class="font-bold text-slate-800">{{ \App\Support\Format::rupiah($booking->total_amount) }}</span></div>
            @if($isEnough)
                <div class="flex justify-between border-t border-[#A8C6E7]/40 pt-2 text-slate-600"><span>Sisa saldo setelah bayar</span><span class="font-bold text-emerald-600">{{ \App\Support\Format::rupiah($balance - $booking->total_amount) }}</span></div>
            @else
                <div class="border-t border-[#A8C6E7]/40 pt-3 text-sm space-y-2">
                    <p class="text-rose-600 font-semibold">Saldo kurang {{ \App\Support\Format::rupiah($shortage) }}.</p>
                    <a href="{{ route('wallet.index', ['kembali' => '/pesanan/'.$booking->booking_code.'/pembayaran', 'nominal' => $topupAmount]) }}"
                       class="inline-block bg-[#7FA8D6] hover:bg-[#6c96c6] text-white text-sm font-semibold px-5 py-2 rounded-full transition">Isi saldo {{ \App\Support\Format::rupiah($topupAmount) }}</a>
                    <p class="text-xs text-slate-500">Setelah top up berhasil kamu otomatis kembali ke halaman ini. Kursi tetap ditahan selama batas waktu belum habis.</p>
                </div>
            @endif
        </div>
        <button @disabled(! $isEnough) class="bg-[#E0A93B] hover:bg-[#cf9a2f] disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold px-8 py-3 rounded-full shadow-md hover:shadow-lg transition">Bayar {{ \App\Support\Format::rupiah($booking->total_amount) }}</button>
    </form>

    <aside class="bg-white/80 backdrop-blur-md rounded-3xl border-2 border-white shadow-xl p-6 h-fit space-y-3 text-sm">
        <h2 class="text-xl font-bold text-slate-700">Rincian</h2>
        <p><span class="font-bold text-[#7FA8D6]">{{ $flight->dep_iata }}</span> &rarr; <span class="font-bold text-[#7FA8D6]">{{ $flight->arr_iata }}</span> &middot; {{ $flight->airline_name }} {{ $flight->flight_iata }}</p>
        <p class="text-slate-600">{{ $flight->departureLocal()->translatedFormat('d F Y, H:i') }} {{ $flight->depTzLabel() }} &middot; {{ $booking->seatClass->label }}</p>
        <ul class="list-disc ml-5 text-slate-600">
            @foreach($booking->passengers as $passenger)<li>{{ $passenger->full_name }}</li>@endforeach
        </ul>
        <div class="border-t border-[#A8C6E7]/40 pt-3 space-y-1">
            <div class="flex justify-between"><span class="text-slate-500">{{ \App\Support\Format::rupiah($booking->price_per_pax) }} &times; {{ $booking->passenger_count }}</span><span class="font-bold text-[#E0A93B] text-lg">{{ \App\Support\Format::rupiah($booking->total_amount) }}</span></div>
        </div>
        <form method="POST" action="{{ route('booking.cancel', $booking->booking_code) }}" onsubmit="return confirm('Batalkan pesanan ini? Kursi akan dilepas.')">@csrf
            <button class="text-rose-500 hover:underline text-xs font-semibold">Batalkan pesanan</button>
        </form>
    </aside>
</div>
@endsection

@push('scripts')
    @include('partials.countdown')
@endpush
