@extends('layouts.app')
@section('title', 'Data Penumpang | AeroFind')

@section('content')
@php $input = 'w-full rounded-xl border-2 border-[#A8C6E7]/50 bg-white px-4 py-2.5 focus:outline-none focus:border-[#7FA8D6]'; @endphp
<a href="{{ route('flights.show', $flight->id) }}" class="text-sm font-semibold text-[#7FA8D6] hover:underline">&larr; Ganti kelas / jumlah penumpang</a>
<h1 class="text-3xl font-bold text-[#7FA8D6] mt-3 mb-6">Data Penumpang</h1>

<form method="POST" action="{{ route('booking.store', $flight->id) }}" class="grid lg:grid-cols-3 gap-6">
    @csrf
    <input type="hidden" name="class" value="{{ $seatClass->code }}">

    <div class="lg:col-span-2 space-y-5">
        @for($i = 0; $i < $qty; $i++)
            <div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md p-6">
                <h2 class="font-bold text-slate-700 mb-4">Penumpang {{ $i + 1 }}</h2>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Nama sesuai identitas</label>
                        <input type="text" name="passengers[{{ $i }}][name]" value="{{ old("passengers.$i.name", $i === 0 ? auth()->user()->name : '') }}" required maxlength="100" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">No. KTP / Paspor</label>
                        <input type="text" name="passengers[{{ $i }}][id_number]" value="{{ old("passengers.$i.id_number") }}" required maxlength="30" class="{{ $input }}">
                    </div>
                </div>
            </div>
        @endfor

        <div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md p-6">
            <h2 class="font-bold text-slate-700 mb-4">Kontak pemesan</h2>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Email</label>
                    <input type="email" name="contact_email" value="{{ old('contact_email', auth()->user()->email) }}" required class="{{ $input }}">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">No. HP</label>
                    <input type="text" name="contact_phone" value="{{ old('contact_phone', auth()->user()->phone) }}" required maxlength="20" class="{{ $input }}">
                </div>
            </div>
        </div>
    </div>

    <aside class="bg-white/80 backdrop-blur-md rounded-3xl border-2 border-white shadow-xl p-6 h-fit space-y-3">
        <h2 class="text-xl font-bold text-slate-700">Ringkasan</h2>
        <div class="flex items-center gap-3">
            <x-airline-logo :code="$flight->airline_iata" :logo="$flight->airline_logo" :name="$flight->airline_name" size="h-10 w-14" />
            <div><p class="font-semibold text-slate-700 leading-tight">{{ $flight->airline_name }}</p><p class="text-xs text-slate-500">{{ $flight->flight_iata }}</p></div>
        </div>
        <p class="text-sm text-slate-600"><span class="font-bold text-[#7FA8D6]">{{ $flight->dep_iata }}</span> &rarr; <span class="font-bold text-[#7FA8D6]">{{ $flight->arr_iata }}</span><br>
            {{ $flight->departureLocal()->translatedFormat('d F Y') }}, {{ $flight->departureLocal()->format('H:i') }} {{ $flight->depTzLabel() }} &ndash; {{ $flight->arrivalLocal()->format('H:i') }} {{ $flight->arrTzLabel() }}</p>
        <div class="border-t border-[#A8C6E7]/40 pt-3 text-sm space-y-1">
            <div class="flex justify-between"><span class="text-slate-500">Kelas</span><span class="font-semibold">{{ $seatClass->label }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Harga / orang</span><span class="font-semibold">{{ \App\Support\Format::rupiah($pricePerPax) }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Penumpang</span><span class="font-semibold">{{ $qty }} orang</span></div>
            <div class="flex justify-between text-lg pt-2"><span class="font-bold">Total</span><span class="font-bold text-[#E0A93B]">{{ \App\Support\Format::rupiah($total) }}</span></div>
        </div>
        <p class="text-xs text-slate-500">Setelah lanjut, kursi ditahan 15 menit dan harga dikunci oleh database. Bayar sebelum batas waktu, kalau tidak pesanan otomatis kedaluwarsa.</p>
        <button class="w-full bg-[#7FA8D6] hover:bg-[#6c96c6] text-white font-bold py-3 rounded-full shadow-md hover:shadow-lg transition">Pesan &amp; tahan kursi</button>
    </aside>
</form>
@endsection
