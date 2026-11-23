@extends('layouts.admin')
@section('title', 'Jadwal Penerbangan')
@section('heading', 'Jadwal Penerbangan')
@section('subheading', 'Jadwal penerbangan harian.')

@section('content')
<div class="flex justify-end mb-4">
    <button type="button" class="bg-[#7FA8D6] text-white font-bold px-6 py-2.5 rounded-full shadow-md opacity-60 cursor-not-allowed" title="Aktif setelah database jadwal dibuat">+ Tambah jadwal</button>
</div>
<div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-[#A8C6E7]/20 text-slate-600 text-left">
            <tr>
                <th class="px-6 py-3 font-semibold">No.</th><th class="px-6 py-3 font-semibold">Maskapai</th><th class="px-6 py-3 font-semibold">Rute</th>
                <th class="px-6 py-3 font-semibold">Berangkat</th><th class="px-6 py-3 font-semibold">Tiba</th><th class="px-6 py-3 font-semibold">Harga</th>
                <th class="px-6 py-3 font-semibold">Kursi</th><th class="px-6 py-3 font-semibold">Status</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[#A8C6E7]/30">
            @foreach($flights as $f)
                <tr class="hover:bg-[#FFF7D6]/60">
                    <td class="px-6 py-3 font-bold text-slate-700">{{ $f['number'] }}</td>
                    <td class="px-6 py-3">{{ $f['airline']['name'] }}</td>
                    <td class="px-6 py-3">{{ $f['from'] }} &rarr; {{ $f['to'] }}</td>
                    <td class="px-6 py-3">{{ $f['depart']->format('H:i') }}</td>
                    <td class="px-6 py-3">{{ $f['arrive']->format('H:i') }}</td>
                    <td class="px-6 py-3 font-semibold text-[#E0A93B]">{{ \App\Support\DummyData::rupiah($f['price']) }}</td>
                    <td class="px-6 py-3">{{ $f['seats_left'] }}</td>
                    <td class="px-6 py-3"><x-status-badge :status="$f['status']" /></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<p class="text-xs text-slate-500 mt-4">Data masih contoh (tahap UI).</p>
@endsection
