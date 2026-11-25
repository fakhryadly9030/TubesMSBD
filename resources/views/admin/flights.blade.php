@extends('layouts.admin')
@section('title', 'Jadwal Penerbangan')
@section('heading', 'Jadwal Penerbangan')
@section('subheading', 'Data AirLabs (real-time) dan jadwal proyeksi harian yang tersimpan di tabel flights.')

@section('content')
@php $field = 'rounded-xl border-2 border-[#A8C6E7]/50 bg-white px-3 py-2 text-sm focus:outline-none focus:border-[#7FA8D6]'; @endphp
<div class="grid lg:grid-cols-3 gap-6 mb-6">
    <form method="POST" action="{{ route('admin.flights.sync') }}" class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md p-5 space-y-3 lg:col-span-2">
        @csrf
        <h2 class="font-bold text-slate-700">Sinkronkan dari AirLabs</h2>
        @if(! $isConfigured)
            <p class="text-sm text-rose-600">AIRLABS_API_KEY belum diisi di .env.</p>
        @endif
        <div class="flex flex-wrap gap-2 items-center">
            <select name="airport" class="{{ $field }}">
                @foreach($syncAirports as $code)
                    <option value="{{ $code }}">{{ $code }} (rutin)</option>
                @endforeach
                @foreach($airports->whereNotIn('iata_code', $syncAirports) as $airport)
                    <option value="{{ $airport->iata_code }}">{{ $airport->iata_code }} &ndash; {{ $airport->municipality }}</option>
                @endforeach
            </select>
            <select name="pages" class="{{ $field }}">
                @foreach([1 => '1 halaman (50 penerbangan)', 2 => '2 halaman (100)', 4 => '4 halaman (200)', 6 => '6 halaman (300)'] as $value => $label)
                    <option value="{{ $value }}" @selected($value === (int) config('services.airlabs.pages', 2))>{{ $label }}</option>
                @endforeach
            </select>
            <button @disabled(! $isConfigured) class="bg-[#7FA8D6] hover:bg-[#6c96c6] disabled:opacity-50 text-white font-bold px-6 py-2 rounded-full shadow-md transition">Sinkronkan sekarang</button>
        </div>
        <p class="text-xs text-slate-500">1 halaman = 1 request = maks. 50 penerbangan (±10 jam ke depan, mulai dari beberapa jam lalu). Bandara sibuk seperti CGK punya ±280 penerbangan, jadi butuh ±6 halaman untuk lengkap.</p>
    </form>
    <div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md p-5">
        <h2 class="font-bold text-slate-700 mb-1">Kuota bulan ini</h2>
        <p class="text-3xl font-bold text-[#7FA8D6]">{{ $quota['used'] }} <span class="text-base text-slate-500">/ {{ $quota['limit'] }}</span></p>
        <p class="text-xs text-slate-500 mt-1">Dihitung dari tabel api_request_logs (database log).</p>
    </div>
</div>

@if($apiLogs->isNotEmpty())
<details class="bg-white/80 rounded-2xl border-2 border-white shadow-md p-4 mb-6 text-sm">
    <summary class="font-semibold text-slate-700 cursor-pointer">Log request AirLabs terakhir</summary>
    <ul class="mt-3 divide-y divide-[#A8C6E7]/30">
        @foreach($apiLogs as $log)
            <li class="py-2 flex justify-between gap-4">
                <span>{{ $log->endpoint }} {{ $log->params['dep_iata'] ?? '' }} &middot; {{ $log->result_count }} baris &middot; {{ $log->duration_ms }} ms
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
        <option value="">Semua sumber</option>
        @foreach(['airlabs' => 'AirLabs (real-time)', 'proyeksi' => 'Proyeksi harian', 'manual' => 'Manual'] as $value => $label)
            <option value="{{ $value }}" @selected($filters['source'] === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <button class="bg-white/80 text-[#7FA8D6] font-bold px-5 py-2 rounded-full shadow-sm">Filter</button>
</form>

<div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-[#A8C6E7]/20 text-slate-600 text-left">
            <tr>
                <th class="px-5 py-3 font-semibold">No.</th><th class="px-5 py-3 font-semibold">Maskapai</th><th class="px-5 py-3 font-semibold">Rute</th>
                <th class="px-5 py-3 font-semibold">Berangkat (lokal)</th><th class="px-5 py-3 font-semibold">Harga mulai</th>
                <th class="px-5 py-3 font-semibold">Kursi</th><th class="px-5 py-3 font-semibold">Status</th><th class="px-5 py-3 font-semibold">Sumber</th>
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
                <tr><td colspan="8" class="px-5 py-8 text-center text-slate-500">Belum ada jadwal. Jalankan sinkronisasi AirLabs.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $flights->links() }}</div>
@endsection