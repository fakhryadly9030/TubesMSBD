@extends('layouts.app')
@section('title', __('messages.airport_board_page_title', ['iata' => $airport->iata_code]))

@section('content')
<a href="{{ route('airports.directory') }}" class="text-sm font-semibold text-[#7FA8D6] hover:underline">&larr; {{ __('messages.airport_board_back') }}</a>

<div class="mt-4 mb-8">
    <p class="text-sm font-bold uppercase tracking-wider text-[#E0A93B]">{{ $airport->iata_code }} &middot; {{ \App\Support\AirportTimezone::label($airport->timezone) }}</p>
    <h1 class="text-3xl md:text-4xl font-bold text-[#7FA8D6]">{{ $airport->name }}</h1>
    <p class="text-slate-600 mt-1">{{ $airport->municipality }}, {{ $airport->iso_country }} &middot; {{ __('messages.airport_board_airlines_count', ['count' => $airlines->count()]) }}
        @if($lastSyncedAt) &middot; {{ __('messages.airport_board_synced', ['time' => $lastSyncedAt->diffForHumans()]) }}@endif
        &middot; {{ __('messages.airport_board_checked') }} <span data-realtime-stamp>{{ now('Asia/Jakarta')->format('H:i') }}</span></p>
</div>

<div class="flex flex-wrap gap-3 mb-10">
    @forelse($airlines as $airline)
        <a href="{{ route('airlines.show', $airline->iata_code) }}" class="bg-white/80 rounded-2xl border-2 border-white px-4 py-2 flex items-center gap-3 hover:shadow-lg transition">
            <x-airline-logo :code="$airline->iata_code" :logo="$airline->logo_url" :name="$airline->name" size="h-8 w-12" />
            <span class="font-semibold text-slate-700 text-sm">{{ $airline->name }}</span>
        </a>
    @empty
        <p class="text-slate-500">{{ __('messages.airport_board_empty_airlines') }}</p>
    @endforelse
</div>

<div class="grid lg:grid-cols-2 gap-8">
    @foreach([__('messages.airport_board_departures') => [$departures, true], __('messages.airport_board_arrivals') => [$arrivals, false]] as $title => [$list, $isDeparture])
        <div>
            <h2 class="text-xl font-bold text-slate-700 mb-3">{{ $title }}</h2>
            <div class="space-y-3">
                @forelse($list as $flight)
                    <a href="{{ route('flights.show', $flight->id) }}" data-flight-id="{{ $flight->id }}" class="block bg-white/80 rounded-2xl border-2 border-white p-4 hover:shadow-lg transition">
                        <div class="flex justify-between items-center gap-3">
                            <div>
                                <p class="font-bold text-slate-700">
                                    {{ ($isDeparture ? $flight->departureLocal() : $flight->arrivalLocal())->format('H:i') }}
                                    {!! $isDeparture ? '&rarr;' : '&larr;' !!}
                                    {{ $isDeparture ? $flight->arr_city.' ('.$flight->arr_iata.')' : $flight->dep_city.' ('.$flight->dep_iata.')' }}
                                </p>
                                <p class="text-xs text-slate-500">{{ $flight->airline_name }} &middot; {{ $flight->flight_iata }} @if($isDeparture)<span data-gate>@if($flight->dep_gate)Gate {{ $flight->dep_gate }}@endif</span>@endif</p>
                            </div>
                            <x-status-badge :status="$flight->statusKey()" :label="$flight->statusLabel()" />
                        </div>
                    </a>
                @empty
                    <p class="text-slate-500 text-sm">{{ __('messages.airport_board_empty_24h') }}</p>
                @endforelse
            </div>
        </div>
    @endforeach
</div>
@endsection

@push('scripts')
    @include('partials.realtime-status')
@endpush
