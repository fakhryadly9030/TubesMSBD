@props(['flight', 'action' => true])
{{-- $flight: App\Models\Views\FlightSchedule (baris view v_jadwal_penerbangan) --}}
<div data-flight-id="{{ $flight->id }}" class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md hover:shadow-lg transition p-5 flex flex-col md:flex-row md:items-center gap-4">
    <div class="flex items-center gap-3 md:w-56 shrink-0">
        <x-airline-logo :code="$flight->airline_iata" :logo="$flight->airline_logo" :name="$flight->airline_name" />
        <div>
            <p class="font-bold text-slate-700 leading-tight">{{ $flight->airline_name }}</p>
            <p class="text-xs text-slate-500">{{ $flight->flight_iata }}@if($flight->aircraft_icao) &middot; {{ $flight->aircraft_icao }}@endif</p>
            @if($flight->isRealtime())
                <span class="inline-flex items-center gap-1 text-[10px] font-bold uppercase tracking-wide text-emerald-600"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>{{ __('messages.flight_card_realtime') }}</span>
            @else
                <span class="text-[10px] font-bold uppercase tracking-wide text-slate-400" title="{{ __('messages.flight_card_projected_title') }}">{{ __('messages.flight_card_regular') }}</span>
            @endif
        </div>
    </div>

    <div class="flex-1 flex items-center justify-between gap-3">
        <div class="text-center">
            <p class="text-2xl font-bold text-slate-800">{{ $flight->departureLocal()->format('H:i') }}</p>
            <p class="text-sm font-semibold text-[#7FA8D6]">{{ $flight->dep_iata }} <span class="text-[10px] text-slate-400">{{ $flight->depTzLabel() }}</span></p>
            <p class="text-xs text-slate-500">{{ $flight->dep_city }}</p>
        </div>
        <div class="flex-1 text-center px-2">
            <p class="text-xs text-slate-500">{{ $flight->durationLabel() }} &middot; {{ __('messages.flight_card_direct') }}</p>
            <div class="flex items-center gap-1 my-1">
                <span class="h-2 w-2 rounded-full bg-[#7FA8D6]"></span>
                <span class="flex-1 border-t-2 border-dashed border-[#A8C6E7]"></span>
                <svg class="h-5 w-5 text-[#E0A93B] rotate-90" fill="currentColor" viewBox="0 0 24 24"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 00-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/></svg>
                <span class="flex-1 border-t-2 border-dashed border-[#A8C6E7]"></span>
                <span class="h-2 w-2 rounded-full bg-[#7FA8D6]"></span>
            </div>
            <x-status-badge :status="$flight->statusKey()" :label="$flight->statusLabel()" />
            <p class="text-[11px] text-slate-500 mt-1" data-gate>@if($flight->dep_gate)Gate {{ $flight->dep_gate }}@endif</p>
        </div>
        <div class="text-center">
            <p class="text-2xl font-bold text-slate-800">{{ $flight->arrivalLocal()->format('H:i') }}</p>
            <p class="text-sm font-semibold text-[#7FA8D6]">{{ $flight->arr_iata }} <span class="text-[10px] text-slate-400">{{ $flight->arrTzLabel() }}</span></p>
            <p class="text-xs text-slate-500">{{ $flight->arr_city }}</p>
        </div>
    </div>

    <div class="md:w-44 shrink-0 md:text-right">
        <p class="text-xs text-slate-500">{{ __('messages.flight_card_from_price') }}</p>
        <p class="text-xl font-bold text-[#E0A93B]">{{ \App\Support\Format::rupiah($flight->harga_mulai) }}</p>
        <p class="text-xs text-slate-500 mb-2" data-seats>{{ __('messages.flight_card_seats_left', ['count' => $flight->seats_available]) }}</p>
        @if($action && $flight->bisa_dipesan)
            <a href="{{ route('flights.show', $flight->id) }}"
               class="inline-block bg-[#7FA8D6] hover:bg-[#6c96c6] text-white text-sm font-semibold px-5 py-2 rounded-full transition shadow-sm">{{ __('messages.flight_card_select') }}</a>
        @endif
    </div>
</div>
