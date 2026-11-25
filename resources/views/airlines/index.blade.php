@extends('layouts.app')
@section('title', 'Maskapai | AeroFind')

@section('content')
<div class="mb-6">
    <h1 class="text-3xl md:text-4xl font-bold text-[#7FA8D6]">Maskapai</h1>
    <p class="text-slate-600 mt-2">{{ $airlines->count() }} maskapai ASEAN dari database. Jadwal tiap maskapai terisi setelah bandara keberangkatannya disinkronkan dari AirLabs.</p>
</div>

<div class="flex flex-wrap gap-2 mb-6 text-sm">
    <a href="{{ route('airlines.index') }}" class="px-4 py-1.5 rounded-full font-semibold {{ $country === '' ? 'bg-[#7FA8D6] text-white' : 'bg-white/80 text-[#7FA8D6]' }}">Semua</a>
    @foreach($countries->where('airlines_count', '>', 0) as $item)
        <a href="{{ route('airlines.index', ['negara' => $item->code]) }}" class="px-4 py-1.5 rounded-full font-semibold {{ $country === $item->code ? 'bg-[#7FA8D6] text-white' : 'bg-white/80 text-[#7FA8D6]' }}">{{ $item->name }} ({{ $item->airlines_count }})</a>
    @endforeach
</div>

<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
    @forelse($airlines as $airline)
        <a href="{{ route('airlines.show', $airline->iata_code) }}"
           class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md hover:shadow-xl hover:-translate-y-1 transition p-5 flex items-center gap-4">
            <x-airline-logo :code="$airline->iata_code" :logo="$airline->logo_url" :name="$airline->name" size="h-14 w-20" />
            <div class="min-w-0">
                <h2 class="font-bold text-slate-700 leading-tight truncate">{{ $airline->name }}</h2>
                <p class="text-xs text-slate-500">{{ $airline->country->name }} &middot; IATA {{ $airline->iata_code }}@if($airline->icao_code) &middot; ICAO {{ $airline->icao_code }}@endif</p>
                <p class="text-xs font-semibold mt-1 {{ $airline->upcoming_flights_count ? 'text-emerald-600' : 'text-slate-400' }}">{{ $airline->upcoming_flights_count ? $airline->upcoming_flights_count.' jadwal tersimpan' : 'Belum ada jadwal tersimpan' }}</p>
            </div>
        </a>
    @empty
        <p class="text-slate-500">Belum ada maskapai. Jalankan <code>php artisan db:seed --class=AirlineSeeder</code>.</p>
    @endforelse
</div>
@endsection