@extends('layouts.app')
@section('title', 'Pesanan Saya | AeroFind')

@section('content')
<div class="mb-8">
    <h1 class="text-3xl md:text-4xl font-bold text-[#7FA8D6]">Pesanan Saya</h1>
    <p class="text-slate-600 mt-2">Riwayat transaksi tiket kamu.</p>
</div>

<div class="space-y-4">
    @forelse($bookings as $b)
        @php $f = $b['flight']; @endphp
        <div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md p-5 flex flex-col md:flex-row md:items-center gap-4 justify-between">
            <div>
                <p class="text-xs text-slate-500">{{ $b['code'] }} &middot; {{ \Carbon\Carbon::parse($b['created_at'])->translatedFormat('d M Y, H:i') }}</p>
                <p class="font-bold text-lg text-slate-700">{{ $f['from'] }} &rarr; {{ $f['to'] }} <span class="text-sm font-medium text-slate-500">{{ $f['airline']['name'] }} {{ $f['number'] }}</span></p>
                <p class="text-sm text-slate-600">{{ $f['depart']->translatedFormat('d F Y, H:i') }} &middot; {{ $b['class_label'] }} &middot; {{ count($b['passengers']) }} penumpang</p>
            </div>
            <div class="flex items-center gap-4">
                <div class="text-right">
                    <p class="text-xl font-bold text-[#E0A93B]">{{ \App\Support\DummyData::rupiah($b['total']) }}</p>
                    <x-status-badge :status="$b['status']" />
                </div>
                @if($b['status'] === 'Lunas')
                    <a href="{{ route('booking.success', $b['code']) }}" class="bg-[#7FA8D6] text-white text-sm font-semibold px-5 py-2 rounded-full hover:bg-[#6c96c6] transition">E-tiket</a>
                @elseif($b['status'] === 'Menunggu Pembayaran')
                    <a href="{{ route('booking.payment', $b['code']) }}" class="bg-[#E0A93B] text-white text-sm font-semibold px-5 py-2 rounded-full hover:bg-[#cf9a2f] transition">Bayar</a>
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
@endsection
