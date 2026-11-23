@extends('layouts.app')
@section('title', 'Pilih Tiket ' . $flight['number'] . ' | AeroFind')

@section('content')
<a href="{{ route('flights.index', ['date' => $date]) }}" class="text-sm font-semibold text-[#7FA8D6] hover:underline">&larr; Kembali ke jadwal</a>
<h1 class="text-3xl font-bold text-[#7FA8D6] mt-3 mb-6">Pilih Kelas & Penumpang</h1>

<div class="mb-6">
    <x-flight-card :flight="$flight" :airports="$airports" :action="false" />
</div>

<form method="GET" action="{{ route('booking.create', $flight['id']) }}" class="grid lg:grid-cols-3 gap-6">
    <input type="hidden" name="date" value="{{ $date }}">

    <div class="lg:col-span-2 space-y-4">
        <h2 class="text-xl font-bold text-slate-700">Kelas kabin</h2>
        @foreach($classes as $key => $c)
            <label class="block cursor-pointer">
                <input type="radio" name="class" value="{{ $key }}" class="peer sr-only" @checked($loop->first)>
                <div class="bg-white/80 rounded-2xl border-2 border-white peer-checked:border-[#7FA8D6] peer-checked:bg-[#A8C6E7]/20 shadow-md p-5 flex items-center justify-between transition">
                    <div>
                        <p class="font-bold text-slate-700">{{ $c['label'] }}</p>
                        <p class="text-sm text-slate-500">{{ $c['perk'] }}</p>
                    </div>
                    <p class="text-xl font-bold text-[#E0A93B]">{{ \App\Support\DummyData::rupiah($flight['price'] * $c['multiplier']) }}<span class="text-xs text-slate-400 font-medium"> /orang</span></p>
                </div>
            </label>
        @endforeach
    </div>

    <div class="bg-white/80 backdrop-blur-md rounded-3xl border-2 border-white shadow-xl p-6 h-fit">
        <h2 class="text-xl font-bold text-slate-700 mb-4">Penumpang</h2>
        <label class="block text-sm font-semibold text-slate-700 mb-1">Jumlah penumpang</label>
        <select name="qty" class="w-full rounded-xl border-2 border-[#A8C6E7]/50 bg-white px-3 py-2.5 mb-5 focus:outline-none focus:border-[#7FA8D6]">
            @for($i = 1; $i <= 5; $i++)<option value="{{ $i }}">{{ $i }} orang</option>@endfor
        </select>
        <button class="w-full bg-[#7FA8D6] hover:bg-[#6c96c6] text-white font-bold py-3 rounded-full shadow-md hover:shadow-lg transition">Lanjut isi data</button>
        @guest
            <p class="text-xs text-slate-500 mt-3 text-center">Kamu akan diminta masuk terlebih dahulu.</p>
        @endguest
    </div>
</form>
@endsection
