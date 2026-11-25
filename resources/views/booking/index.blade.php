@extends('layouts.app')
@section('title', 'Pesanan Saya | AeroFind')

@section('content')
<div class="mb-8">
    <h1 class="text-3xl md:text-4xl font-bold text-[#7FA8D6]">Pesanan Saya</h1>
    <p class="text-slate-600 mt-2">Riwayat pemesanan tiket kamu.</p>
</div>

<div class="space-y-4">
    @forelse($bookings as $booking)
        @php $flight = $booking->schedule; @endphp
        <div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md p-5 flex flex-col md:flex-row md:items-center gap-4 justify-between">
            <div>
                <p class="text-xs text-slate-500">{{ $booking->booking_code }} &middot; dipesan {{ $booking->created_at->setTimezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</p>
                <p class="font-bold text-lg text-slate-700">{{ $flight->dep_iata }} &rarr; {{ $flight->arr_iata }} <span class="text-sm font-medium text-slate-500">{{ $flight->airline_name }} {{ $flight->flight_iata }}</span></p>
                <p class="text-sm text-slate-600">{{ $flight->departureLocal()->translatedFormat('d F Y, H:i') }} {{ $flight->depTzLabel() }} &middot; {{ $booking->seatClass->label }} &middot; {{ $booking->passenger_count }} penumpang</p>
                @if($booking->isPending())
                    <p class="text-xs text-amber-600 font-semibold mt-1">Bayar sebelum {{ $booking->expires_at->setTimezone('Asia/Jakarta')->format('H:i') }} WIB</p>
                @endif
            </div>
            <div class="flex items-center gap-4">
                <div class="text-right">
                    <p class="text-xl font-bold text-[#E0A93B]">{{ \App\Support\Format::rupiah($booking->total_amount) }}</p>
                    <x-status-badge :status="$booking->status" :label="$booking->statusLabel()" />
                </div>
                @if($booking->isPaid())
                    <a href="{{ route('booking.success', $booking->booking_code) }}" class="bg-[#7FA8D6] text-white text-sm font-semibold px-5 py-2 rounded-full hover:bg-[#6c96c6] transition">E-tiket</a>
                @elseif($booking->isPending())
                    <a href="{{ route('booking.payment', $booking->booking_code) }}" class="bg-[#E0A93B] text-white text-sm font-semibold px-5 py-2 rounded-full hover:bg-[#cf9a2f] transition">Bayar</a>
                @endif
            </div>
        </div>
    @empty
        <div class="bg-white/80 rounded-2xl border-2 border-white p-10 text-center">
            <p class="text-slate-500 mb-4">Belum ada pesanan.</p>
            <a href="{{ route('flights.index') }}" class="bg-[#7FA8D6] hover:bg-[#6c96c6] text-white font-bold px-6 py-2.5 rounded-full shadow-md transition">Cari penerbangan</a>
        </div>
    @endforelse
</div>

<div class="mt-6">{{ $bookings->links() }}</div>
@endsection
