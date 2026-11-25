@extends('layouts.app')
@section('title', $airline->name.' | AeroFind')

@section('content')
<a href="{{ route('airlines.index') }}" class="text-sm font-semibold text-[#7FA8D6] hover:underline">&larr; {{ __('messages.airline_back_all') }}</a>

<div class="bg-white/80 backdrop-blur-md p-8 rounded-3xl border-2 border-white shadow-xl mt-4 mb-8 flex flex-col sm:flex-row gap-6 items-start">
    <x-airline-logo :code="$airline->iata_code" :logo="$airline->logo_url" :name="$airline->name" size="h-20 w-32" />
    <div>
        <h1 class="text-3xl font-bold text-[#7FA8D6]">{{ $airline->name }}</h1>
        <p class="text-sm text-slate-500 mb-2">{{ $airline->country->localizedName() }} &middot; IATA {{ $airline->iata_code }}@if($airline->icao_code) &middot; ICAO {{ $airline->icao_code }}@endif</p>
        <a href="{{ route('flights.index', ['airline' => $airline->iata_code]) }}" class="inline-block bg-[#7FA8D6] hover:bg-[#6c96c6] text-white text-sm font-semibold px-5 py-2 rounded-full transition">{{ __('messages.airline_find_tickets', ['code' => $airline->iata_code]) }}</a>
    </div>
</div>

<h2 class="text-xl font-bold text-slate-700 mb-3">{{ __('messages.airline_dep_airports') }}</h2>
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    @forelse($airports as $airport)
        <a href="{{ route('airports.airlines', $airport->iata_code) }}" class="bg-white/80 rounded-2xl border-2 border-white p-4 hover:shadow-lg transition">
            <p class="text-2xl font-bold text-[#E0A93B]">{{ $airport->iata_code }}</p>
            <p class="font-semibold text-slate-700 text-sm">{{ $airport->name }}</p>
            <p class="text-xs text-slate-500">{{ $airport->municipality }}, {{ $airport->iso_country }}</p>
        </a>
    @empty
        <p class="text-slate-500 text-sm sm:col-span-4">{{ __('messages.airline_dep_empty') }}</p>
    @endforelse
</div>

<h2 class="text-xl font-bold text-slate-700 mb-3">{{ __('messages.airline_upcoming_flights') }}</h2>
<div class="space-y-4">
    @forelse($flights as $flight)
        <x-flight-card :flight="$flight" />
    @empty
        <p class="text-slate-500">{{ __('messages.airline_flights_empty') }}</p>
    @endforelse
</div>
@endsection

@push('scripts')
    @include('partials.realtime-status')
@endpush
