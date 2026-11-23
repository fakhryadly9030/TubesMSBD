@extends('layouts.app')
@section('title', 'E-Tiket ' . $booking['code'] . ' | AeroFind')

@section('content')
@php $f = $booking['flight']; @endphp
<div class="max-w-3xl mx-auto">
    <div class="text-center mb-6">
        <div class="mx-auto h-14 w-14 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mb-3">
            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
        </div>
        <h1 class="text-3xl font-bold text-[#7FA8D6]">Pembayaran Berhasil</h1>
        <p class="text-slate-600">E-tiket juga dikirim ke {{ $booking['contact_email'] }}</p>
    </div>

    <div class="bg-white rounded-3xl border-2 border-white shadow-xl overflow-hidden">
        <div class="bg-[#7FA8D6] text-white px-8 py-5 flex justify-between items-center">
            <div class="font-bold text-xl">Aero<span class="text-[#FFE08A]">Find</span> E-Ticket</div>
            <div class="text-right"><p class="text-xs text-white/80">Kode booking</p><p class="font-bold text-xl tracking-widest">{{ $booking['code'] }}</p></div>
        </div>
        <div class="p-8">
            <div class="flex items-center justify-between mb-6">
                <div><p class="text-4xl font-bold text-slate-800">{{ $f['from'] }}</p><p class="text-sm text-slate-500">{{ $booking['airports'][$f['from']]['city'] }}</p><p class="font-semibold">{{ $f['depart']->format('H:i') }}</p></div>
                <div class="flex-1 mx-4 border-t-2 border-dashed border-[#A8C6E7] relative"><svg class="h-6 w-6 text-[#E0A93B] rotate-90 absolute -top-3 left-1/2 -translate-x-1/2 bg-white" fill="currentColor" viewBox="0 0 24 24"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 00-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/></svg></div>
                <div class="text-right"><p class="text-4xl font-bold text-slate-800">{{ $f['to'] }}</p><p class="text-sm text-slate-500">{{ $booking['airports'][$f['to']]['city'] }}</p><p class="font-semibold">{{ $f['arrive']->format('H:i') }}</p></div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm bg-[#A8C6E7]/20 rounded-2xl p-4 mb-6">
                <div><p class="text-slate-500 text-xs">Tanggal</p><p class="font-semibold">{{ $f['depart']->translatedFormat('d M Y') }}</p></div>
                <div><p class="text-slate-500 text-xs">Penerbangan</p><p class="font-semibold">{{ $f['number'] }}</p></div>
                <div><p class="text-slate-500 text-xs">Kelas</p><p class="font-semibold">{{ $booking['class_label'] }}</p></div>
                <div><p class="text-slate-500 text-xs">Pembayaran</p><p class="font-semibold">{{ $booking['method'] }}</p></div>
            </div>
            <h2 class="font-bold text-slate-700 mb-2">Penumpang</h2>
            <ul class="divide-y divide-[#A8C6E7]/40 text-sm mb-6">
                @foreach($booking['passengers'] as $i => $p)
                    <li class="py-2 flex justify-between"><span>{{ $i + 1 }}. {{ $p['name'] }}</span><span class="text-slate-500">{{ $p['id_number'] }}</span></li>
                @endforeach
            </ul>
            <div class="flex justify-between items-center border-t-2 border-dashed border-[#A8C6E7] pt-4">
                <span class="font-bold">Total dibayar</span><span class="text-2xl font-bold text-[#E0A93B]">{{ \App\Support\DummyData::rupiah($booking['total']) }}</span>
            </div>
        </div>
    </div>

    <div class="flex flex-wrap gap-3 justify-center mt-6">
        <button onclick="window.print()" class="bg-white/80 hover:bg-white text-[#7FA8D6] font-bold px-6 py-2.5 rounded-full shadow-sm transition">Cetak tiket</button>
        <a href="{{ route('booking.index') }}" class="bg-[#7FA8D6] hover:bg-[#6c96c6] text-white font-bold px-6 py-2.5 rounded-full shadow-md transition">Pesanan saya</a>
    </div>
</div>
@endsection
