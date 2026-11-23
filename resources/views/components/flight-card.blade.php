@props(['flight', 'airports', 'date' => null, 'action' => true])
<div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md hover:shadow-lg transition p-5 flex flex-col md:flex-row md:items-center gap-4">
    <div class="flex items-center gap-3 md:w-52 shrink-0">
        <div class="h-11 w-11 rounded-xl flex items-center justify-center text-white font-bold text-sm" style="background: {{ $flight['airline']['color'] }}">{{ $flight['airline']['code'] }}</div>
        <div>
            <p class="font-bold text-slate-700 leading-tight">{{ $flight['airline']['name'] }}</p>
            <p class="text-xs text-slate-500">{{ $flight['number'] }}</p>
        </div>
    </div>

    <div class="flex-1 flex items-center justify-between gap-3">
        <div class="text-center">
            <p class="text-2xl font-bold text-slate-800">{{ $flight['depart']->format('H:i') }}</p>
            <p class="text-sm font-semibold text-[#7FA8D6]">{{ $flight['from'] }}</p>
            <p class="text-xs text-slate-500">{{ $airports[$flight['from']]['city'] ?? '' }}</p>
        </div>
        <div class="flex-1 text-center px-2">
            <p class="text-xs text-slate-500">{{ intdiv($flight['duration'], 60) }}j {{ $flight['duration'] % 60 }}m &middot; Langsung</p>
            <div class="flex items-center gap-1 my-1">
                <span class="h-2 w-2 rounded-full bg-[#7FA8D6]"></span>
                <span class="flex-1 border-t-2 border-dashed border-[#A8C6E7]"></span>
                <svg class="h-5 w-5 text-[#E0A93B] rotate-90" fill="currentColor" viewBox="0 0 24 24"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 00-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/></svg>
                <span class="flex-1 border-t-2 border-dashed border-[#A8C6E7]"></span>
                <span class="h-2 w-2 rounded-full bg-[#7FA8D6]"></span>
            </div>
            <x-status-badge :status="$flight['status']" />
        </div>
        <div class="text-center">
            <p class="text-2xl font-bold text-slate-800">{{ $flight['arrive']->format('H:i') }}</p>
            <p class="text-sm font-semibold text-[#7FA8D6]">{{ $flight['to'] }}</p>
            <p class="text-xs text-slate-500">{{ $airports[$flight['to']]['city'] ?? '' }}</p>
        </div>
    </div>

    <div class="md:w-44 shrink-0 md:text-right">
        <p class="text-xs text-slate-500">mulai dari</p>
        <p class="text-xl font-bold text-[#E0A93B]">{{ \App\Support\DummyData::rupiah($flight['price']) }}</p>
        <p class="text-xs text-slate-500 mb-2">Sisa {{ $flight['seats_left'] }} kursi</p>
        @if($action)
            <a href="{{ route('flights.show', ['id' => $flight['id'], 'date' => $date ?? $flight['depart']->toDateString()]) }}"
               class="inline-block bg-[#7FA8D6] hover:bg-[#6c96c6] text-white text-sm font-semibold px-5 py-2 rounded-full transition shadow-sm">Pilih</a>
        @endif
    </div>
</div>
