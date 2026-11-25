@extends('layouts.app')
@section('title', 'Pilih Tiket '.$flight->flight_iata.' | AeroFind')

@section('content')
<a href="{{ route('flights.index', ['from' => $flight->dep_iata, 'to' => $flight->arr_iata, 'date' => $flight->flight_date->toDateString()]) }}" class="text-sm font-semibold text-[#7FA8D6] hover:underline">&larr; Kembali ke jadwal</a>
<h1 class="text-3xl font-bold text-[#7FA8D6] mt-3 mb-6">Pilih Kelas & Penumpang</h1>

<div class="mb-6">
    <x-flight-card :flight="$flight" :action="false" />
</div>

<div class="grid md:grid-cols-4 gap-3 mb-8 text-sm" data-flight-id="{{ $flight->id }}">
    @foreach([
        ['Tanggal', $flight->departureLocal()->translatedFormat('l, d F Y')],
        ['Terminal / Gate', ($flight->dep_terminal ? 'T'.$flight->dep_terminal : '-').' / '.($flight->dep_gate ?: '-')],
        ['Sumber data', $flight->isRealtime() ? 'AirLabs (real-time)' : 'Jadwal reguler (proyeksi)'],
        ['Terakhir sinkron', $flight->last_synced_at ? $flight->last_synced_at->setTimezone('Asia/Jakarta')->format('d M H:i').' WIB' : '-'],
    ] as [$label, $value])
        <div class="bg-white/70 rounded-2xl border-2 border-white p-4">
            <p class="text-xs text-slate-500">{{ $label }}</p>
            <p class="font-semibold text-slate-700">{{ $value }}</p>
        </div>
    @endforeach
    <p class="md:col-span-4 text-xs text-orange-600 font-semibold" data-estimated></p>
</div>

@if($flight->bisa_dipesan)
<form method="GET" action="{{ route('booking.create', $flight->id) }}" class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-4">
        <h2 class="text-xl font-bold text-slate-700">Kelas kabin</h2>
        @foreach($classes as $class)
            <label class="block cursor-pointer">
                <input type="radio" name="class" value="{{ $class->code }}" class="peer sr-only" @checked($loop->first)>
                <div class="bg-white/80 rounded-2xl border-2 border-white peer-checked:border-[#7FA8D6] peer-checked:bg-[#A8C6E7]/20 shadow-md p-5 flex items-center justify-between transition">
                    <div>
                        <p class="font-bold text-slate-700">{{ $class->label }}</p>
                        <p class="text-sm text-slate-500">{{ $class->perk }}</p>
                    </div>
                    <p class="text-xl font-bold text-[#E0A93B]">{{ \App\Support\Format::rupiah($class->price) }}<span class="text-xs text-slate-400 font-medium"> /orang</span></p>
                </div>
            </label>
        @endforeach
        <p class="text-xs text-slate-500">Harga dihitung fungsi database <code>fn_harga_tiket</code>: harga dasar rute &times; kelas kabin, naik hingga 30% saat kursi makin penuh.</p>
    </div>

    <div class="bg-white/80 backdrop-blur-md rounded-3xl border-2 border-white shadow-xl p-6 h-fit">
        <h2 class="text-xl font-bold text-slate-700 mb-4">Penumpang</h2>
        <label class="block text-sm font-semibold text-slate-700 mb-1">Jumlah penumpang</label>
        <select name="qty" class="w-full rounded-xl border-2 border-[#A8C6E7]/50 bg-white px-3 py-2.5 mb-5 focus:outline-none focus:border-[#7FA8D6]">
            @for($i = 1; $i <= min(5, $flight->seats_available); $i++)<option value="{{ $i }}">{{ $i }} orang</option>@endfor
        </select>
        <button class="w-full bg-[#7FA8D6] hover:bg-[#6c96c6] text-white font-bold py-3 rounded-full shadow-md hover:shadow-lg transition">Lanjut isi data</button>
        @guest
            <p class="text-xs text-slate-500 mt-3 text-center">Kamu akan diminta masuk terlebih dahulu.</p>
        @endguest
    </div>
</form>
@else
    <div class="bg-white/80 rounded-2xl border-2 border-white p-6 text-slate-600">Penerbangan ini sudah tidak bisa dipesan (sudah dekat waktu berangkat, kursi habis, atau statusnya berubah).</div>
@endif

@if($statusHistory->isNotEmpty())
    <h2 class="text-xl font-bold text-slate-700 mt-10 mb-3">Riwayat status (AirLabs)</h2>
    <ul class="bg-white/80 rounded-2xl border-2 border-white divide-y divide-[#A8C6E7]/30 text-sm">
        @foreach($statusHistory as $log)
            <li class="px-5 py-3 flex justify-between">
                <span>{{ $log->old_status }} &rarr; <b>{{ $log->new_status }}</b>@if($log->new_delay_minutes) (delay {{ $log->new_delay_minutes }} mnt)@endif</span>
                <span class="text-slate-500">{{ $log->recorded_at->setTimezone('Asia/Jakarta')->format('d M H:i') }} WIB</span>
            </li>
        @endforeach
    </ul>
@endif
@endsection

@push('scripts')
    @include('partials.realtime-status')
@endpush
