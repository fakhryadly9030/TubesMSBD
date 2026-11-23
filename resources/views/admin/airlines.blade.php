@extends('layouts.admin')
@section('title', 'Maskapai')
@section('heading', 'Maskapai')
@section('subheading', 'Kelola maskapai dan bandara yang dilayani.')

@section('content')
<div class="flex justify-end mb-4">
    <button type="button" class="bg-[#7FA8D6] hover:bg-[#6c96c6] text-white font-bold px-6 py-2.5 rounded-full shadow-md transition opacity-60 cursor-not-allowed" title="Aktif setelah database maskapai dibuat">+ Tambah maskapai</button>
</div>
<div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-[#A8C6E7]/20 text-slate-600 text-left">
            <tr><th class="px-6 py-3 font-semibold">Maskapai</th><th class="px-6 py-3 font-semibold">Negara</th><th class="px-6 py-3 font-semibold">Bandara (hub)</th><th class="px-6 py-3 font-semibold text-right">Aksi</th></tr>
        </thead>
        <tbody class="divide-y divide-[#A8C6E7]/30">
            @foreach($airlines as $a)
                <tr class="hover:bg-[#FFF7D6]/60">
                    <td class="px-6 py-3">
                        <div class="flex items-center gap-3">
                            <div class="h-9 w-9 rounded-lg flex items-center justify-center text-white font-bold text-xs" style="background: {{ $a['color'] }}">{{ $a['code'] }}</div>
                            <span class="font-bold text-slate-700">{{ $a['name'] }}</span>
                        </div>
                    </td>
                    <td class="px-6 py-3">{{ $a['country'] }}</td>
                    <td class="px-6 py-3">
                        @foreach($a['hubs'] as $h)<span class="text-xs font-bold px-2 py-1 rounded-full bg-[#A8C6E7]/30 text-[#7FA8D6] mr-1">{{ $h }}</span>@endforeach
                    </td>
                    <td class="px-6 py-3 text-right whitespace-nowrap">
                        <a href="{{ route('airlines.show', $a['code']) }}" class="text-[#7FA8D6] font-semibold hover:underline">Lihat</a>
                        <span class="text-slate-300 mx-1">|</span><span class="text-slate-400">Edit</span>
                        <span class="text-slate-300 mx-1">|</span><span class="text-slate-400">Hapus</span>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<p class="text-xs text-slate-500 mt-4">Tambah/edit/hapus akan aktif setelah tabel maskapai dibuat.</p>
@endsection
