@extends('layouts.app')
@section('title', 'Maskapai di ' . $airport['iata'] . ' | AeroFind')

@section('content')
<a href="{{ route('airports.directory') }}" class="text-sm font-semibold text-[#7FA8D6] hover:underline">&larr; Direktori bandara</a>

<div class="mt-4 mb-8">
    <p class="text-sm font-bold uppercase tracking-wider text-[#E0A93B]">{{ $airport['iata'] }}</p>
    <h1 class="text-3xl md:text-4xl font-bold text-[#7FA8D6]">{{ $airport['name'] }}</h1>
    <p class="text-slate-600 mt-1">{{ $airport['city'] }}, {{ $airport['country'] }} &middot; {{ $airlines->count() }} maskapai beroperasi</p>
</div>

<h2 class="text-xl font-bold text-slate-700 mb-3">Maskapai di bandara ini</h2>
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-10">
    @forelse($airlines as $airline)
        <a href="{{ route('airlines.show', $airline['code']) }}" class="bg-white/80 rounded-2xl border-2 border-white p-4 flex items-center gap-3 hover:shadow-lg transition">
            <div class="h-12 w-12 rounded-xl flex items-center justify-center text-white font-bold" style="background: {{ $airline['color'] }}">{{ $airline['code'] }}</div>
            <div>
                <p class="font-bold text-slate-700">{{ $airline['name'] }}</p>
                <p class="text-xs text-slate-500">{{ $airline['country'] }}</p>
            </div>
        </a>
    @empty
        <p class="text-slate-500">Belum ada data maskapai.</p>
    @endforelse
</div>

@php $airportsAll = \App\Support\DummyData::airports(); @endphp
<div class="grid lg:grid-cols-2 gap-8">
    <div>
        <h2 class="text-xl font-bold text-slate-700 mb-3">Keberangkatan</h2>
        <div class="space-y-3">
            @forelse($departures as $f)
                <a href="{{ route('flights.show', $f['id']) }}" class="block bg-white/80 rounded-2xl border-2 border-white p-4 hover:shadow-lg transition">
                    <div class="flex justify-between items-center">
                        <div><p class="font-bold text-slate-700">{{ $f['depart']->format('H:i') }} &rarr; {{ $airportsAll[$f['to']]['city'] }} ({{ $f['to'] }})</p>
                        <p class="text-xs text-slate-500">{{ $f['airline']['name'] }} &middot; {{ $f['number'] }}</p></div>
                        <x-status-badge :status="$f['status']" />
                    </div>
                </a>
            @empty
                <p class="text-slate-500 text-sm">Tidak ada keberangkatan.</p>
            @endforelse
        </div>
    </div>
    <div>
        <h2 class="text-xl font-bold text-slate-700 mb-3">Kedatangan</h2>
        <div class="space-y-3">
            @forelse($arrivals as $f)
                <a href="{{ route('flights.show', $f['id']) }}" class="block bg-white/80 rounded-2xl border-2 border-white p-4 hover:shadow-lg transition">
                    <div class="flex justify-between items-center">
                        <div><p class="font-bold text-slate-700">{{ $f['arrive']->format('H:i') }} &larr; {{ $airportsAll[$f['from']]['city'] }} ({{ $f['from'] }})</p>
                        <p class="text-xs text-slate-500">{{ $f['airline']['name'] }} &middot; {{ $f['number'] }}</p></div>
                        <x-status-badge :status="$f['status']" />
                    </div>
                </a>
            @empty
                <p class="text-slate-500 text-sm">Tidak ada kedatangan.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
