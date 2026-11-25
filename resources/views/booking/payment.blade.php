@extends('layouts.app')
@section('title', __('messages.booking_payment_title'))

@section('content')
@php
    $flight = $booking->schedule;
    $balance = auth()->user()->fresh()->balance;
    $isEnough = $balance >= $booking->total_amount;
    $shortage = max(0, $booking->total_amount - $balance);
    $topupAmount = max(\App\Services\WalletService::MIN_TOPUP, (int) ceil($shortage / 10000) * 10000);
@endphp
<h1 class="text-3xl font-bold text-[#7FA8D6] mb-1">{{ __('messages.booking_payment_heading') }}</h1>
<p class="text-slate-600 mb-6">{{ __('messages.booking_code_label') }} <span class="font-bold text-slate-800 tracking-widest">{{ $booking->booking_code }}</span>
    &middot; {{ __('messages.booking_complete_within') }} <span class="font-bold text-rose-600" data-countdown="{{ $booking->expires_at->toIso8601String() }}">--:--</span></p>

<div class="grid lg:grid-cols-3 gap-6">
    <form method="POST" action="{{ route('booking.pay', $booking->booking_code) }}" class="lg:col-span-2 space-y-4">
        @csrf
        <h2 class="text-xl font-bold text-slate-700">{{ __('messages.booking_pay_with_wallet') }}</h2>
        <div class="bg-white/80 rounded-2xl border-2 border-white shadow-md p-5 space-y-2">
            <div class="flex justify-between text-slate-600"><span>{{ __('messages.booking_your_balance') }}</span><span class="font-bold text-slate-800">{{ \App\Support\Format::rupiah($balance) }}</span></div>
            <div class="flex justify-between text-slate-600"><span>{{ __('messages.booking_order_total') }}</span><span class="font-bold text-slate-800">{{ \App\Support\Format::rupiah($booking->total_amount) }}</span></div>
            @if($isEnough)
                <div class="flex justify-between border-t border-[#A8C6E7]/40 pt-2 text-slate-600"><span>{{ __('messages.booking_remaining_balance') }}</span><span class="font-bold text-emerald-600">{{ \App\Support\Format::rupiah($balance - $booking->total_amount) }}</span></div>
            @else
                <div class="border-t border-[#A8C6E7]/40 pt-3 text-sm space-y-2">
                    <p class="text-rose-600 font-semibold">{{ __('messages.booking_shortage', ['amount' => \App\Support\Format::rupiah($shortage)]) }}</p>
                    <a href="{{ route('wallet.index', ['kembali' => '/pesanan/'.$booking->booking_code.'/pembayaran', 'nominal' => $topupAmount]) }}"
                       class="inline-block bg-[#7FA8D6] hover:bg-[#6c96c6] text-white text-sm font-semibold px-5 py-2 rounded-full transition">{{ __('messages.booking_topup_btn', ['amount' => \App\Support\Format::rupiah($topupAmount)]) }}</a>
                    <p class="text-xs text-slate-500">{{ __('messages.booking_topup_note') }}</p>
                </div>
            @endif
        </div>
        <button @disabled(! $isEnough) class="bg-[#E0A93B] hover:bg-[#cf9a2f] disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold px-8 py-3 rounded-full shadow-md hover:shadow-lg transition">{{ __('messages.booking_pay_btn', ['amount' => \App\Support\Format::rupiah($booking->total_amount)]) }}</button>
    </form>

    <aside class="bg-white/80 backdrop-blur-md rounded-3xl border-2 border-white shadow-xl p-6 h-fit space-y-3 text-sm">
        <h2 class="text-xl font-bold text-slate-700">{{ __('messages.booking_details_heading') }}</h2>
        <p><span class="font-bold text-[#7FA8D6]">{{ $flight->dep_iata }}</span> &rarr; <span class="font-bold text-[#7FA8D6]">{{ $flight->arr_iata }}</span> &middot; {{ $flight->airline_name }} {{ $flight->flight_iata }}</p>
        <p class="text-slate-600">{{ $flight->departureLocal()->translatedFormat('d F Y, H:i') }} {{ $flight->depTzLabel() }} &middot; {{ $booking->seatClass->localizedLabel() }}</p>
        <ul class="list-disc ml-5 text-slate-600">
            @foreach($booking->passengers as $passenger)<li>{{ $passenger->full_name }}</li>@endforeach
        </ul>
        <div class="border-t border-[#A8C6E7]/40 pt-3 space-y-1">
            <div class="flex justify-between"><span class="text-slate-500">{{ \App\Support\Format::rupiah($booking->price_per_pax) }} &times; {{ $booking->passenger_count }}</span><span class="font-bold text-[#E0A93B] text-lg">{{ \App\Support\Format::rupiah($booking->total_amount) }}</span></div>
        </div>
        <form method="POST" action="{{ route('booking.cancel', $booking->booking_code) }}" onsubmit="return confirm(@json(__('messages.booking_cancel_confirm')))">@csrf
            <button class="text-rose-500 hover:underline text-xs font-semibold">{{ __('messages.booking_cancel_btn') }}</button>
        </form>
    </aside>
</div>
@endsection

@push('scripts')
    @include('partials.countdown')
@endpush
