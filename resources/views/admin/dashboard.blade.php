@extends('layouts.admin')
@section('title', __('messages.admin_dash_title'))
@section('heading', __('messages.admin_dash_title'))
@section('subheading', __('messages.admin_dash_sub'))

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
    @foreach([
        [__('messages.admin_stat_revenue'), \App\Support\Format::rupiah($stats['revenue']), 'text-[#E0A93B]'],
        [__('messages.admin_stat_bookings'), $stats['bookings'], 'text-[#7FA8D6]'],
        [__('messages.admin_stat_flights'), $stats['flights'], 'text-[#7FA8D6]'],
        [__('messages.admin_stat_airlines'), $stats['airlines'], 'text-[#7FA8D6]'],
        [__('messages.admin_stat_users'), $stats['users'], 'text-[#7FA8D6]'],
    ] as [$label, $value, $color])
        <div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md p-5">
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">{{ $label }}</p>
            <p class="text-2xl font-bold mt-1 {{ $color }}">{{ $value }}</p>
        </div>
    @endforeach
</div>

<div class="grid lg:grid-cols-3 gap-6 mb-8">
    <div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md p-5 lg:col-span-2">
        <h2 class="font-bold text-slate-700 mb-3">{{ __('messages.admin_top_airlines') }} <span class="text-xs font-normal text-slate-500">(view v_laporan_penjualan_harian)</span></h2>
        @forelse($topAirlines as $row)
            <div class="flex justify-between text-sm py-1.5 border-b border-[#A8C6E7]/30 last:border-0">
                <span>{{ $row->airline_name }} ({{ $row->airline_iata }}) &middot; {{ __('messages.admin_pax_unit', ['count' => $row->penumpang]) }}</span>
                <span class="font-semibold text-[#E0A93B]">{{ \App\Support\Format::rupiah($row->pendapatan) }}</span>
            </div>
        @empty
            <p class="text-sm text-slate-500">{{ __('messages.admin_no_sales') }}</p>
        @endforelse
    </div>
    <div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md p-5">
        <h2 class="font-bold text-slate-700 mb-3">{{ __('messages.admin_airlabs_quota') }}</h2>
        <p class="text-3xl font-bold text-[#7FA8D6]">{{ $quota['used'] }} <span class="text-base text-slate-500">/ {{ $quota['limit'] }}</span></p>
        <div class="h-2 bg-[#A8C6E7]/30 rounded-full mt-2 overflow-hidden"><div class="h-full bg-[#7FA8D6]" style="width: {{ min(100, $quota['limit'] ? round($quota['used'] / $quota['limit'] * 100) : 0) }}%"></div></div>
        @if($apiUsage)
            <p class="text-xs text-slate-500 mt-3">{{ __('messages.admin_api_usage_summary', ['success' => $apiUsage->berhasil, 'failed' => $apiUsage->gagal, 'avg' => $apiUsage->rata_durasi_ms]) }}</p>
        @endif
        <a href="{{ route('admin.flights') }}" class="inline-block mt-3 text-sm font-semibold text-[#7FA8D6] hover:underline">{{ __('messages.admin_sync_link') }} &rarr;</a>
    </div>
</div>

<div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md overflow-hidden">
    <div class="px-6 py-4 flex justify-between items-center border-b border-[#A8C6E7]/40">
        <h2 class="font-bold text-slate-700">{{ __('messages.admin_latest_bookings') }}</h2>
        <a href="{{ route('admin.transactions') }}" class="text-sm font-semibold text-[#7FA8D6] hover:underline">{{ __('messages.admin_view_all') }}</a>
    </div>
    @include('admin._transactions-table', ['transactions' => $latest])
</div>
@endsection
