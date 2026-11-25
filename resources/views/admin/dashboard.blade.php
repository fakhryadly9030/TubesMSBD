@extends('layouts.admin')
@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('subheading', 'Ringkasan aktivitas AeroFind dari database transaksi dan database log.')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
    @foreach([
        ['Pendapatan (lunas)', \App\Support\Format::rupiah($stats['revenue']), 'text-[#E0A93B]'],
        ['Pesanan', $stats['bookings'], 'text-[#7FA8D6]'],
        ['Jadwal mendatang', $stats['flights'], 'text-[#7FA8D6]'],
        ['Maskapai aktif', $stats['airlines'], 'text-[#7FA8D6]'],
        ['Pengguna', $stats['users'], 'text-[#7FA8D6]'],
    ] as [$label, $value, $color])
        <div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md p-5">
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">{{ $label }}</p>
            <p class="text-2xl font-bold mt-1 {{ $color }}">{{ $value }}</p>
        </div>
    @endforeach
</div>

<div class="grid lg:grid-cols-3 gap-6 mb-8">
    <div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md p-5 lg:col-span-2">
        <h2 class="font-bold text-slate-700 mb-3">Maskapai terlaris <span class="text-xs font-normal text-slate-500">(view v_laporan_penjualan_harian)</span></h2>
        @forelse($topAirlines as $row)
            <div class="flex justify-between text-sm py-1.5 border-b border-[#A8C6E7]/30 last:border-0">
                <span>{{ $row->airline_name }} ({{ $row->airline_iata }}) &middot; {{ $row->penumpang }} penumpang</span>
                <span class="font-semibold text-[#E0A93B]">{{ \App\Support\Format::rupiah($row->pendapatan) }}</span>
            </div>
        @empty
            <p class="text-sm text-slate-500">Belum ada penjualan lunas.</p>
        @endforelse
    </div>
    <div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md p-5">
        <h2 class="font-bold text-slate-700 mb-3">Kuota AirLabs bulan ini</h2>
        <p class="text-3xl font-bold text-[#7FA8D6]">{{ $quota['used'] }} <span class="text-base text-slate-500">/ {{ $quota['limit'] }}</span></p>
        <div class="h-2 bg-[#A8C6E7]/30 rounded-full mt-2 overflow-hidden"><div class="h-full bg-[#7FA8D6]" style="width: {{ min(100, $quota['limit'] ? round($quota['used'] / $quota['limit'] * 100) : 0) }}%"></div></div>
        @if($apiUsage)
            <p class="text-xs text-slate-500 mt-3">{{ $apiUsage->berhasil }} berhasil, {{ $apiUsage->gagal }} gagal, rata-rata {{ $apiUsage->rata_durasi_ms }} ms (database log).</p>
        @endif
        <a href="{{ route('admin.flights') }}" class="inline-block mt-3 text-sm font-semibold text-[#7FA8D6] hover:underline">Sinkronkan jadwal &rarr;</a>
    </div>
</div>

<div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md overflow-hidden">
    <div class="px-6 py-4 flex justify-between items-center border-b border-[#A8C6E7]/40">
        <h2 class="font-bold text-slate-700">Pesanan terbaru</h2>
        <a href="{{ route('admin.transactions') }}" class="text-sm font-semibold text-[#7FA8D6] hover:underline">Lihat semua</a>
    </div>
    @include('admin._transactions-table', ['transactions' => $latest])
</div>
@endsection
