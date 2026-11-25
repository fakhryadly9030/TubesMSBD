@extends('layouts.app')
@section('title', 'E-Tiket '.$booking->booking_code.' | AeroFind')

@section('content')
@php $flight = $booking->schedule; @endphp
<div class="max-w-3xl mx-auto">
    <div class="text-center mb-6">
        <div class="mx-auto h-14 w-14 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mb-3">
            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
        </div>
        <h1 class="text-3xl font-bold text-[#7FA8D6]">E-Tiket Terbit</h1>
        <p class="text-slate-600">Dibayar {{ $booking->paid_at->setTimezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB &middot; kontak {{ $booking->contact_email }}</p>
    </div>

    <div class="bg-white rounded-3xl border-2 border-white shadow-xl overflow-hidden" data-flight-id="{{ $flight->id }}">
        <div class="bg-[#7FA8D6] text-white px-8 py-5 flex justify-between items-center">
            <div class="font-bold text-xl">Aero<span class="text-[#FFE08A]">Find</span> E-Ticket</div>
            <div class="text-right"><p class="text-xs text-white/80">Kode booking</p><p class="font-bold text-xl tracking-widest">{{ $booking->booking_code }}</p></div>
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
            <p class="text-xs text-slate-400 text-center mb-6">Status penerbangan diperbarui otomatis (terakhir dicek <span data-realtime-stamp>{{ now('Asia/Jakarta')->format('H:i') }}</span>)</p>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm bg-[#A8C6E7]/20 rounded-2xl p-4 mb-6">
                <div><p class="text-slate-500 text-xs">Tanggal</p><p class="font-semibold">{{ $flight->departureLocal()->translatedFormat('d M Y') }}</p></div>
                <div><p class="text-slate-500 text-xs">Penerbangan</p><p class="font-semibold">{{ $flight->airline_name }} {{ $flight->flight_iata }}</p></div>
                <div><p class="text-slate-500 text-xs">Kelas</p><p class="font-semibold">{{ $booking->seatClass->label }} ({{ $booking->seatClass->baggage_kg }} kg)</p></div>
                <div><p class="text-slate-500 text-xs">Terminal / Gate</p><p class="font-semibold">{{ $flight->dep_terminal ?: '-' }} / <span data-gate>{{ $flight->dep_gate ?: '-' }}</span></p></div>
            </div>
            <h2 class="font-bold text-slate-700 mb-2">Penumpang</h2>
            <ul class="divide-y divide-[#A8C6E7]/40 text-sm mb-6">
                @foreach($booking->passengers as $i => $passenger)
                    <li class="py-2 flex justify-between gap-3"><span>{{ $i + 1 }}. {{ $passenger->full_name }} <span class="text-slate-400">({{ $passenger->maskedIdNumber() }})</span></span><span class="font-mono font-semibold text-slate-700">{{ $passenger->ticket_number }}</span></li>
                @endforeach
            </ul>
            <div class="flex justify-between items-center border-t-2 border-dashed border-[#A8C6E7] pt-4">
                <span class="font-bold">Total dibayar (saldo)</span><span class="text-2xl font-bold text-[#E0A93B]">{{ \App\Support\Format::rupiah($booking->total_amount) }}</span>
            </div>
        </div>
    </div>

    <details class="mt-6 bg-white/70 rounded-2xl border-2 border-white p-4 text-sm">
        <summary class="font-semibold text-slate-700 cursor-pointer">Riwayat status pesanan</summary>
        <ul class="mt-3 space-y-1 text-slate-600">
            @foreach($booking->histories as $history)
                <li>{{ $history->changed_at->setTimezone('Asia/Jakarta')->format('d M H:i:s') }} WIB &mdash; {{ \App\Models\Booking::STATUS_LABELS[$history->old_status] ?? 'Dibuat' }} &rarr; <b>{{ \App\Models\Booking::STATUS_LABELS[$history->new_status] ?? $history->new_status }}</b></li>
            @endforeach
        </ul>
    </details>

    <div class="flex flex-wrap gap-3 justify-center mt-6 print:hidden">
        <button onclick="window.print()" class="bg-white/80 hover:bg-white text-[#7FA8D6] font-bold px-6 py-2.5 rounded-full shadow-sm transition">Cetak tiket</button>
        <a href="{{ route('booking.index') }}" class="bg-[#7FA8D6] hover:bg-[#6c96c6] text-white font-bold px-6 py-2.5 rounded-full shadow-md transition">Pesanan saya</a>
        @if($refundEstimate > 0)
            <form method="POST" action="{{ route('booking.cancel', $booking->booking_code) }}" onsubmit="return confirm('Batalkan tiket? Saldo yang kembali {{ \App\Support\Format::rupiah($refundEstimate) }}.')">@csrf
                <button class="bg-white/80 hover:bg-white text-rose-500 font-bold px-6 py-2.5 rounded-full shadow-sm transition">Batalkan (refund {{ \App\Support\Format::rupiah($refundEstimate) }})</button>
            </form>
        @endif
    </div>
    <p class="text-xs text-slate-500 text-center mt-3">Kebijakan refund: &ge; 24 jam sebelum berangkat 100%, 3&ndash;24 jam 75%, kurang dari 3 jam tidak bisa dibatalkan.</p>
</div>
@endsection

@push('scripts')
    @include('partials.realtime-status')
@endpush
