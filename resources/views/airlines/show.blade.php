@extends('layouts.app')
@section('title', $airline['name'] . ' | AeroFind')

@section('content')
<a href="{{ route('airlines.index') }}" class="text-sm font-semibold text-[#7FA8D6] hover:underline">&larr; Semua maskapai</a>

<div class="bg-white/80 backdrop-blur-md p-8 rounded-3xl border-2 border-white shadow-xl mt-4 mb-8 flex flex-col sm:flex-row gap-6 items-start">
    <div class="h-20 w-20 rounded-3xl flex items-center justify-center text-white font-bold text-2xl shrink-0" style="background: {{ $airline['color'] }}">{{ $airline['code'] }}</div>
    <div>
        <h1 class="text-3xl font-bold text-[#7FA8D6]">{{ $airline['name'] }}</h1>
        <p class="text-sm text-slate-500 mb-2">{{ $airline['country'] }}</p>
        <p class="text-slate-600">{{ $airline['about'] }}</p>
    </div>
</div>

<h2 class="text-xl font-bold text-slate-700 mb-3">Bandara yang dilayani</h2>
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
    @foreach($airports as $airport)
        <a href="{{ route('airports.airlines', $airport['iata']) }}" class="bg-white/80 rounded-2xl border-2 border-white p-4 hover:shadow-lg transition">
            <p class="text-2xl font-bold text-[#E0A93B]">{{ $airport['iata'] }}</p>
            <p class="font-semibold text-slate-700">{{ $airport['name'] }}</p>
            <p class="text-xs text-slate-500">{{ $airport['city'] }}, {{ $airport['country'] }}</p>
        </a>
    @endforeach
</div>

<h2 class="text-xl font-bold text-slate-700 mb-3">Jadwal terdekat</h2>
<div class="space-y-4">
    @forelse($flights as $flight)
        <x-flight-card :flight="$flight" :airports="\App\Support\DummyData::airports()" />
    @empty
        <p class="text-slate-500">Belum ada jadwal untuk maskapai ini.</p>
    @endforelse
</div>
@endsection
