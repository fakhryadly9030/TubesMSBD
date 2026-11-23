@extends('layouts.app')
@section('title', 'Jadwal Penerbangan | AeroFind')

@section('content')
<div class="mb-8">
    <h1 class="text-3xl md:text-4xl font-bold text-[#7FA8D6]">Jadwal Penerbangan</h1>
    <p class="text-slate-600 mt-2">Cari penerbangan, lalu pilih untuk memesan tiket.</p>
</div>

<form method="GET" action="{{ route('flights.index') }}"
      class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md p-4 mb-6 grid grid-cols-2 lg:grid-cols-6 gap-3">
    @foreach(['from' => 'Asal', 'to' => 'Tujuan'] as $name => $label)
        <select name="{{ $name }}" class="rounded-xl border-2 border-[#A8C6E7]/50 bg-white px-3 py-2.5 text-sm focus:outline-none focus:border-[#7FA8D6]">
            <option value="">{{ $label }}: semua</option>
            @foreach($airports as $a)
                <option value="{{ $a['iata'] }}" @selected($filters[$name] === $a['iata'])>{{ $a['city'] }} ({{ $a['iata'] }})</option>
            @endforeach
        </select>
    @endforeach
    <input type="date" name="date" value="{{ $filters['date'] }}" min="{{ now()->toDateString() }}"
           class="rounded-xl border-2 border-[#A8C6E7]/50 bg-white px-3 py-2.5 text-sm focus:outline-none focus:border-[#7FA8D6]">
    <select name="airline" class="rounded-xl border-2 border-[#A8C6E7]/50 bg-white px-3 py-2.5 text-sm focus:outline-none focus:border-[#7FA8D6]">
        <option value="">Semua maskapai</option>
        @foreach($airlines as $al)
            <option value="{{ $al['code'] }}" @selected($filters['airline'] === $al['code'])>{{ $al['name'] }}</option>
        @endforeach
    </select>
    <select name="sort" class="rounded-xl border-2 border-[#A8C6E7]/50 bg-white px-3 py-2.5 text-sm focus:outline-none focus:border-[#7FA8D6]">
        <option value="time" @selected($filters['sort'] === 'time')>Urut: jam berangkat</option>
        <option value="price" @selected($filters['sort'] === 'price')>Urut: termurah</option>
    </select>
    <button class="bg-[#7FA8D6] hover:bg-[#6c96c6] text-white font-bold rounded-full px-6 py-2.5 shadow-md transition">Cari</button>
</form>

<p class="text-sm text-slate-500 mb-4">{{ $flights->count() }} penerbangan &middot; {{ \Carbon\Carbon::parse($filters['date'])->translatedFormat('l, d F Y') }}</p>

<div class="space-y-4">
    @forelse($flights as $flight)
        <x-flight-card :flight="$flight" :airports="$airports" :date="$filters['date']" />
    @empty
        <div class="bg-white/80 rounded-2xl border-2 border-white p-10 text-center text-slate-500">Tidak ada penerbangan yang cocok dengan filter.</div>
    @endforelse
</div>
@endsection
