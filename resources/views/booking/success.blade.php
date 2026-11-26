@extends('layouts.app')
@section('title', __('messages.booking_success_title', ['code' => $booking->booking_code]))

@section('content')
@php $flight = $booking->schedule; @endphp
<div class="max-w-3xl mx-auto">
    <div class="text-center mb-6">
        <div class="mx-auto h-14 w-14 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mb-3">
            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
        </div>
        <h1 class="text-3xl font-bold text-[#7FA8D6]">{{ __('messages.booking_success_heading') }}</h1>
        <p class="text-slate-600">{{ __('messages.booking_paid_at', ['time' => $booking->paid_at->setTimezone('Asia/Jakarta')->translatedFormat('d M Y, H:i')]) }} &middot; {{ __('messages.booking_contact_label', ['email' => $booking->contact_email]) }}</p>
    </div>

    <div class="bg-white rounded-3xl border-2 border-white shadow-xl overflow-hidden" data-flight-id="{{ $flight->id }}">
        <div class="bg-[#7FA8D6] text-white px-8 py-5 flex justify-between items-center">
            <div class="font-bold text-xl">Aero<span class="text-[#FFE08A]">{{ __('messages.navbar_brand_sub') }}</span> E-Ticket</div>
            <div class="text-right"><p class="text-xs text-white/80">{{ __('messages.booking_code_short') }}</p><p class="font-bold text-xl tracking-widest">{{ $booking->booking_code }}</p></div>
        </div>
        <div class="p-8">
            <div class="flex items-center justify-between mb-2">
                <div><p class="text-4xl font-bold text-slate-800">{{ $flight->dep_iata }}</p><p class="text-sm text-slate-500">{{ $flight->dep_city }}</p><p class="font-semibold">{{ $flight->departureLocal()->format('H:i') }} {{ $flight->depTzLabel() }}</p></div>
                <div class="flex-1 mx-4 text-center">
                    <div class="border-t-2 border-dashed border-[#A8C6E7] relative mb-3"><svg class="h-6 w-6 text-[#E0A93B] rotate-90 absolute -top-3 left-1/2 -translate-x-1/2 bg-white" fill="currentColor" viewBox="0 0 24 24"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 00-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/></svg></div>
                    <x-status-badge :status="$flight->statusKey()" :label="$flight->statusLabel()" />
                    <p class="text-xs text-orange-600 font-semibold mt-1" data-estimated></p>
                </div>
                <div class="text-right"><p class="text-4xl font-bold text-slate-800">{{ $flight->arr_iata }}</p><p class="text-sm text-slate-500">{{ $flight->arr_city }}</p><p class="font-semibold">{{ $flight->arrivalLocal()->format('H:i') }} {{ $flight->arrTzLabel() }}</p></div>
            </div>
            <p class="text-xs text-slate-400 text-center mb-6">{{ __('messages.booking_realtime_note') }} <span data-realtime-stamp>{{ now('Asia/Jakarta')->format('H:i') }}</span>)</p>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm bg-[#A8C6E7]/20 rounded-2xl p-4 mb-6">
                <div><p class="text-slate-500 text-xs">{{ __('messages.flight_show_date') }}</p><p class="font-semibold">{{ $flight->departureLocal()->translatedFormat('d M Y') }}</p></div>
                <div><p class="text-slate-500 text-xs">{{ __('messages.booking_flight_label') }}</p><p class="font-semibold">{{ $flight->airline_name }} {{ $flight->flight_iata }}</p></div>
                <div><p class="text-slate-500 text-xs">{{ __('messages.booking_summary_class') }}</p><p class="font-semibold">{{ $booking->seatClass->localizedLabel() }} ({{ $booking->seatClass->baggage_kg }} kg)</p></div>
                <div><p class="text-slate-500 text-xs">{{ __('messages.flight_show_terminal_gate') }}</p><p class="font-semibold">{{ $flight->dep_terminal ?: '-' }} / <span data-gate>{{ $flight->dep_gate ?: '-' }}</span></p></div>
            </div>
            <h2 class="font-bold text-slate-700 mb-2">{{ __('messages.booking_passengers_label') }}</h2>
            <ul class="divide-y divide-[#A8C6E7]/40 text-sm mb-6">
                @foreach($booking->passengers as $i => $passenger)
                    <li class="py-2 flex justify-between gap-3"><span>{{ $i + 1 }}. {{ $passenger->full_name }} <span class="text-slate-400">({{ $passenger->maskedIdNumber() }})</span></span><span class="font-mono font-semibold text-slate-700">{{ $passenger->ticket_number }}</span></li>
                @endforeach
            </ul>
            <div class="flex justify-between items-center border-t-2 border-dashed border-[#A8C6E7] pt-4">
                <span class="font-bold">{{ __('messages.booking_total_paid') }}</span><span class="text-2xl font-bold text-[#E0A93B]">{{ \App\Support\Format::rupiah($booking->total_amount) }}</span>
            </div>
        </div>
    </div>

    <details class="mt-6 bg-white/70 rounded-2xl border-2 border-white p-4 text-sm">
        <summary class="font-semibold text-slate-700 cursor-pointer">{{ __('messages.booking_history_summary') }}</summary>
        <ul class="mt-3 space-y-1 text-slate-600">
            @foreach($booking->histories as $history)
                <li>{{ $history->changed_at->setTimezone('Asia/Jakarta')->format('d M H:i:s') }} WIB &mdash; {{ \App\Models\Booking::localizedStatusLabel($history->old_status) }} &rarr; <b>{{ \App\Models\Booking::localizedStatusLabel($history->new_status) }}</b></li>
            @endforeach
        </ul>
    </details>

    <div class="flex flex-wrap gap-3 justify-center mt-6 print:hidden">
        <button onclick="window.print()" class="bg-white/80 hover:bg-white text-[#7FA8D6] font-bold px-6 py-2.5 rounded-full shadow-sm transition">{{ __('messages.booking_print_btn') }}</button>
        <a href="{{ route('booking.index') }}" class="bg-[#7FA8D6] hover:bg-[#6c96c6] text-white font-bold px-6 py-2.5 rounded-full shadow-md transition">{{ __('messages.booking_my_bookings_btn') }}</a>
    </div>

    @php
        $minutesLeft = (int) now()->diffInMinutes($flight->departure_at, false);
        $timeLeft = $minutesLeft >= 1440
            ? __('messages.booking_refund_days_hours', ['days' => intdiv($minutesLeft, 1440), 'hours' => intdiv($minutesLeft % 1440, 60)])
            : __('messages.booking_refund_hours_minutes', ['hours' => intdiv(max($minutesLeft, 0), 60), 'minutes' => max($minutesLeft, 0) % 60]);
        $refundPercent = $booking->total_amount > 0 ? (int) round($refundEstimate / $booking->total_amount * 100) : 0;
    @endphp
    <div class="mt-6 bg-white/80 rounded-2xl border-2 border-rose-100 p-5 text-sm print:hidden">
        <h2 class="font-bold text-slate-700 mb-1">{{ __('messages.booking_refund_heading') }}</h2>
        <p class="text-slate-600 mb-3">
            @if($minutesLeft > 0)
                {!! __('messages.booking_refund_time_left', ['time' => '<b>'.e($timeLeft).'</b>']) !!}
            @else
                {{ __('messages.booking_refund_departed') }}
            @endif
            {{ __('messages.booking_refund_to_wallet') }}
        </p>
        @if($refundEstimate > 0)
            <form method="POST" action="{{ route('booking.cancel', $booking->booking_code) }}" onsubmit="return confirm(@json(__('messages.booking_cancel_refund_confirm', ['amount' => \App\Support\Format::rupiah($refundEstimate)])))">@csrf
                <button class="bg-rose-500 hover:bg-rose-600 text-white font-bold px-6 py-2.5 rounded-full shadow-md transition">
                    {{ __('messages.booking_cancel_refund_btn', ['amount' => \App\Support\Format::rupiah($refundEstimate)]) }} ({{ $refundPercent }}%)
                </button>
            </form>
        @else
            <p class="bg-rose-50 text-rose-600 font-semibold rounded-xl px-4 py-3">{{ __('messages.booking_refund_too_late') }}</p>
        @endif
        <p class="text-xs text-slate-500 mt-3">{!! __('messages.booking_refund_policy') !!} {{ __('messages.booking_refund_airline_note') }}</p>
    </div>
</div>
@endsection

@push('scripts')
    @include('partials.realtime-status')
@endpush