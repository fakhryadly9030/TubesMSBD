@extends('layouts.app')
@section('title', 'Jadwal Penerbangan | AeroFind')

@section('content')
@php $field = 'rounded-xl border-2 border-[#A8C6E7]/50 bg-white px-3 py-2.5 text-sm focus:outline-none focus:border-[#7FA8D6]'; @endphp
<div class="mb-8">
    <h1 class="text-3xl md:text-4xl font-bold text-[#7FA8D6]">Jadwal Penerbangan</h1>
    <p class="text-slate-600 mt-2">Jadwal maskapai ASEAN dari AirLabs. Status diperbarui otomatis tiap menit.</p>
</div>

<form method="GET" action="{{ route('flights.index') }}"
      class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md p-4 mb-4 grid grid-cols-2 lg:grid-cols-6 gap-3">
    @foreach(['from' => ['Asal', $departureCounts], 'to' => ['Tujuan', $arrivalCounts]] as $name => [$label, $counts])
        <select name="{{ $name }}" class="{{ $field }}" aria-label="{{ $label }}">
            <option value="">{{ $label }}: semua</option>
            @foreach($airports->groupBy('iso_country') as $country => $list)
                <optgroup label="{{ $country }}">
                    @foreach($list->sortByDesc(fn ($airport) => $counts[$airport->iata_code] ?? 0) as $airport)
                        <option value="{{ $airport->iata_code }}" @selected($filters[$name] === $airport->iata_code)>
                            {{ $airport->municipality ?: $airport->name }} ({{ $airport->iata_code }}){{ isset($counts[$airport->iata_code]) ? ' · '.$counts[$airport->iata_code].' jadwal' : '' }}
                        </option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
    @endforeach
    <input type="date" name="date" value="{{ $filters['date'] }}" min="{{ now('Asia/Jakarta')->toDateString() }}" class="{{ $field }}">
    <select name="airline" class="{{ $field }}">
        <option value="">Semua maskapai</option>
        @foreach($airlines as $airline)
            <option value="{{ $airline->iata_code }}" @selected($filters['airline'] === $airline->iata_code)>{{ $airline->name }}</option>
        @endforeach
    </select>
    <select name="sort" class="{{ $field }}">
        <option value="time" @selected($filters['sort'] === 'time')>Urut: jam berangkat</option>
        <option value="price" @selected($filters['sort'] === 'price')>Urut: termurah</option>
    </select>
    <button class="bg-[#7FA8D6] hover:bg-[#6c96c6] text-white font-bold rounded-full px-6 py-2.5 shadow-md transition">Cari</button>
</form>

<div class="flex flex-wrap items-center justify-between gap-2 text-sm text-slate-500 mb-4">
    <p>{{ $flights->total() }} penerbangan &middot; {{ \Carbon\Carbon::parse($filters['date'])->translatedFormat('l, d F Y') }}</p>
    <p>
        @if($lastSyncedAt)
            Data {{ $filters['from'] }} disinkronkan {{ $lastSyncedAt->diffForHumans() }} &middot;
        @endif
        Status dicek: <span data-realtime-stamp>{{ now('Asia/Jakarta')->format('H:i') }}</span>
    </p>
</div>

<div class="space-y-4">
    @forelse($flights as $flight)
        <x-flight-card :flight="$flight" />
    @empty
        <div class="bg-white/80 rounded-2xl border-2 border-white p-10 text-center text-slate-500 space-y-3">
            <p>Tidak ada penerbangan yang bisa dipesan pada tanggal ini untuk filter tersebut.</p>
            @if($nextDate)
                <a href="{{ route('flights.index', array_merge(request()->query(), ['date' => $nextDate])) }}"
                   class="inline-block bg-[#7FA8D6] hover:bg-[#6c96c6] text-white font-bold px-6 py-2.5 rounded-full shadow-md transition">
                    Lihat jadwal terdekat: {{ \Carbon\Carbon::parse($nextDate)->translatedFormat('l, d F Y') }}
                </a>
            @elseif(! $isAirLabsReady)
                <p class="text-xs">API key AirLabs belum diatur, jadi jadwal belum bisa diambil.</p>
            @elseif($filters['from'] === '')
                <p class="text-xs">Pilih <b>bandara asal</b>: jadwal dari bandara itu otomatis diambil dari AirLabs (paling sering 1x per {{ config('services.airlabs.refresh_minutes') }} menit). Angka "· N jadwal" di daftar menunjukkan bandara yang datanya sudah tersimpan.</p>
            @else
                <p class="text-xs">Belum ada jadwal maskapai ASEAN dari {{ $filters['from'] }} ke tujuan ini. AirLabs hanya memberi ±10 jam ke depan, dan rute yang jarang mungkin belum terambil; admin bisa menyinkronkan lebih banyak halaman.</p>
            @endif
        </div>
    @endforelse
</div>

<div class="mt-6">{{ $flights->links() }}</div>
@endsection

@push('scripts')
    @include('partials.realtime-status')
@endpush