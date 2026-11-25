@extends('layouts.admin')
@section('title', __('messages.admin_flights_title'))
@section('heading', __('messages.admin_flights_title'))
@section('subheading', __('messages.admin_flights_sub'))

@section('content')
@php $field = 'rounded-xl border-2 border-[#A8C6E7]/50 bg-white px-3 py-2 text-sm focus:outline-none focus:border-[#7FA8D6]'; @endphp
<div class="grid lg:grid-cols-3 gap-6 mb-6">
    <form method="POST" action="{{ route('admin.flights.sync') }}" class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md p-5 space-y-3 lg:col-span-2">
        @csrf
        <h2 class="font-bold text-slate-700">{{ __('messages.admin_sync_heading') }}</h2>
        @if(! $isConfigured)
            <p class="text-sm text-rose-600">{{ __('messages.admin_airlabs_missing_key') }}</p>
        @endif
        <div class="flex flex-wrap gap-2 items-center">
            <select name="airport" class="{{ $field }}">
                @foreach($syncAirports as $code)
                    <option value="{{ $code }}">{{ $code }} ({{ __('messages.admin_sync_routine') }})</option>
                @endforeach
                @foreach($airports->whereNotIn('iata_code', $syncAirports) as $airport)
                    <option value="{{ $airport->iata_code }}">{{ $airport->iata_code }} &ndash; {{ $airport->municipality }}</option>
                @endforeach
            </select>
            <select name="pages" class="{{ $field }}">
                @foreach([1 => __('messages.admin_sync_pages_1'), 2 => __('messages.admin_sync_pages_2'), 4 => __('messages.admin_sync_pages_4'), 6 => __('messages.admin_sync_pages_6')] as $value => $label)
                    <option value="{{ $value }}" @selected($value === (int) config('services.airlabs.pages', 2))>{{ $label }}</option>
                @endforeach
            </select>
            <button @disabled(! $isConfigured) class="bg-[#7FA8D6] hover:bg-[#6c96c6] disabled:opacity-50 text-white font-bold px-6 py-2 rounded-full shadow-md transition">{{ __('messages.admin_sync_now') }}</button>
        </div>
        <p class="text-xs text-slate-500">{{ __('messages.admin_sync_note') }}</p>
    </form>
    <div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md p-5">
        <h2 class="font-bold text-slate-700 mb-1">{{ __('messages.admin_quota_month') }}</h2>
        <p class="text-3xl font-bold text-[#7FA8D6]">{{ $quota['used'] }} <span class="text-base text-slate-500">/ {{ $quota['limit'] }}</span></p>
        <p class="text-xs text-slate-500 mt-1">{{ __('messages.admin_quota_note') }}</p>
    </div>
</div>

@if($apiLogs->isNotEmpty())
<details class="bg-white/80 rounded-2xl border-2 border-white shadow-md p-4 mb-6 text-sm">
    <summary class="font-semibold text-slate-700 cursor-pointer">{{ __('messages.admin_recent_logs') }}</summary>
    <ul class="mt-3 divide-y divide-[#A8C6E7]/30">
        @foreach($apiLogs as $log)
            <li class="py-2 flex justify-between gap-4">
                <span>{{ $log->endpoint }} {{ $log->params['dep_iata'] ?? '' }} &middot; {{ __('messages.admin_log_rows', ['count' => $log->result_count]) }} &middot; {{ $log->duration_ms }} ms
                    @if(! $log->success)<span class="text-rose-600">&middot; {{ $log->error_message }}</span>@endif</span>
                <span class="text-slate-500 whitespace-nowrap">{{ $log->requested_at->setTimezone('Asia/Jakarta')->format('d M H:i') }}</span>
            </li>
        @endforeach
    </ul>
</details>
@endif

<form method="GET" class="flex flex-wrap gap-2 mb-4">
    <input type="date" name="date" value="{{ $filters['date'] }}" class="{{ $field }}">
    <select name="source" class="{{ $field }}">
        <option value="">{{ __('messages.admin_all_sources') }}</option>
        @foreach(['airlabs' => __('messages.admin_source_airlabs'), 'proyeksi' => __('messages.admin_source_projected'), 'manual' => __('messages.admin_source_manual')] as $value => $label)
            <option value="{{ $value }}" @selected($filters['source'] === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <button class="bg-white/80 text-[#7FA8D6] font-bold px-5 py-2 rounded-full shadow-sm">{{ __('messages.admin_btn_filter') }}</button>
</form>

<div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-[#A8C6E7]/20 text-slate-600 text-left">
            <tr>
                <th class="px-5 py-3 font-semibold">{{ __('messages.admin_col_no') }}</th><th class="px-5 py-3 font-semibold">{{ __('messages.admin_col_airline') }}</th><th class="px-5 py-3 font-semibold">{{ __('messages.admin_col_route') }}</th>
                <th class="px-5 py-3 font-semibold">{{ __('messages.admin_col_dep_local') }}</th><th class="px-5 py-3 font-semibold">{{ __('messages.admin_col_base_price') }}</th>
                <th class="px-5 py-3 font-semibold">{{ __('messages.admin_col_seats') }}</th><th class="px-5 py-3 font-semibold">{{ __('messages.admin_col_status') }}</th><th class="px-5 py-3 font-semibold">{{ __('messages.admin_col_source') }}</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[#A8C6E7]/30">
            @forelse($flights as $flight)
                <tr class="hover:bg-[#FFF7D6]/60">
                    <td class="px-5 py-3 font-bold text-slate-700"><a href="{{ route('flights.show', $flight->id) }}" class="hover:underline">{{ $flight->flight_iata }}</a></td>
                    <td class="px-5 py-3">{{ $flight->airline_name }}</td>
                    <td class="px-5 py-3">{{ $flight->dep_iata }} &rarr; {{ $flight->arr_iata }}</td>
                    <td class="px-5 py-3 whitespace-nowrap">{{ $flight->departureLocal()->format('d M H:i') }} {{ $flight->depTzLabel() }}</td>
                    <td class="px-5 py-3 font-semibold text-[#E0A93B]">{{ \App\Support\Format::rupiah($flight->harga_mulai) }}</td>
                    <td class="px-5 py-3">{{ $flight->seats_available }}/{{ $flight->seats_total }}</td>
                    <td class="px-5 py-3"><x-status-badge :status="$flight->statusKey()" :label="$flight->statusLabel()" /></td>
                    <td class="px-5 py-3 text-xs">{{ $flight->source }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-5 py-8 text-center text-slate-500">{{ __('messages.admin_flights_empty') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $flights->links() }}</div>
@endsection