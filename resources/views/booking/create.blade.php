@extends('layouts.app')
@section('title', 'Data Penumpang | AeroFind')

@section('content')
<h1 class="text-3xl font-bold text-[#7FA8D6] mb-6">Data Penumpang</h1>

<form method="POST" action="{{ route('booking.store', $flight['id']) }}" class="grid lg:grid-cols-3 gap-6">
    @csrf
    <input type="hidden" name="date" value="{{ $date }}">
    <input type="hidden" name="class" value="{{ $class }}">

    <div class="lg:col-span-2 space-y-5">
        @for($i = 0; $i < $qty; $i++)
            <div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md p-6">
                <h2 class="font-bold text-slate-700 mb-4">Penumpang {{ $i + 1 }}</h2>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Nama sesuai identitas</label>
                        <input type="text" name="passengers[{{ $i }}][name]" value="{{ old("passengers.$i.name") }}" required
                               class="w-full rounded-xl border-2 border-[#A8C6E7]/50 bg-white px-4 py-2.5 focus:outline-none focus:border-[#7FA8D6]">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">No. KTP / Paspor</label>
                        <input type="text" name="passengers[{{ $i }}][id_number]" value="{{ old("passengers.$i.id_number") }}" required
                               class="w-full rounded-xl border-2 border-[#A8C6E7]/50 bg-white px-4 py-2.5 focus:outline-none focus:border-[#7FA8D6]">
                    </div>
                </div>
            </div>
        @endfor

        <div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md p-6">
            <h2 class="font-bold text-slate-700 mb-4">Kontak pemesan</h2>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Email</label>
                    <input type="email" name="contact_email" value="{{ old('contact_email', auth()->user()->email) }}" required
                           class="w-full rounded-xl border-2 border-[#A8C6E7]/50 bg-white px-4 py-2.5 focus:outline-none focus:border-[#7FA8D6]">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">No. HP</label>
                    <input type="text" name="contact_phone" value="{{ old('contact_phone') }}" required
                           class="w-full rounded-xl border-2 border-[#A8C6E7]/50 bg-white px-4 py-2.5 focus:outline-none focus:border-[#7FA8D6]">
                </div>
            </div>
        </div>
    </div>

    <aside class="bg-white/80 backdrop-blur-md rounded-3xl border-2 border-white shadow-xl p-6 h-fit space-y-3">
        <h2 class="text-xl font-bold text-slate-700">Ringkasan</h2>
        <div class="flex items-center gap-3">
            <div class="h-10 w-10 rounded-xl flex items-center justify-center text-white font-bold text-sm" style="background: {{ $flight['airline']['color'] }}">{{ $flight['airline']['code'] }}</div>
            <div><p class="font-semibold text-slate-700 leading-tight">{{ $flight['airline']['name'] }}</p><p class="text-xs text-slate-500">{{ $flight['number'] }}</p></div>
        </div>
        <p class="text-sm text-slate-600"><span class="font-bold text-[#7FA8D6]">{{ $flight['from'] }}</span> &rarr; <span class="font-bold text-[#7FA8D6]">{{ $flight['to'] }}</span><br>
            {{ $flight['depart']->translatedFormat('d F Y') }}, {{ $flight['depart']->format('H:i') }}&ndash;{{ $flight['arrive']->format('H:i') }}</p>
        <div class="border-t border-[#A8C6E7]/40 pt-3 text-sm space-y-1">
            <div class="flex justify-between"><span class="text-slate-500">Kelas</span><span class="font-semibold">{{ $classInfo['label'] }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Penumpang</span><span class="font-semibold">{{ $qty }} orang</span></div>
            <div class="flex justify-between text-lg pt-2"><span class="font-bold">Total</span><span class="font-bold text-[#E0A93B]">{{ \App\Support\DummyData::rupiah($total) }}</span></div>
        </div>
        <button class="w-full bg-[#7FA8D6] hover:bg-[#6c96c6] text-white font-bold py-3 rounded-full shadow-md hover:shadow-lg transition">Lanjut ke pembayaran</button>
    </aside>
</form>
@endsection
