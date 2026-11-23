@extends('layouts.app')
@section('title', 'Maskapai | AeroFind')

@section('content')
<div class="mb-8">
    <h1 class="text-3xl md:text-4xl font-bold text-[#7FA8D6]">Maskapai</h1>
    <p class="text-slate-600 mt-2">Maskapai yang melayani rute di kawasan ASEAN.</p>
</div>

<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
    @foreach($airlines as $airline)
        <a href="{{ route('airlines.show', $airline['code']) }}"
           class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md hover:shadow-xl hover:-translate-y-1 transition p-6">
            <div class="flex items-center gap-4 mb-4">
                <div class="h-14 w-14 rounded-2xl flex items-center justify-center text-white font-bold text-lg" style="background: {{ $airline['color'] }}">{{ $airline['code'] }}</div>
                <div>
                    <h2 class="font-bold text-lg text-slate-700 leading-tight">{{ $airline['name'] }}</h2>
                    <p class="text-xs text-slate-500">{{ $airline['country'] }}</p>
                </div>
            </div>
            <p class="text-sm text-slate-600 mb-4">{{ $airline['about'] }}</p>
            <div class="flex flex-wrap gap-2">
                @foreach($airline['hubs'] as $hub)
                    <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-[#A8C6E7]/30 text-[#7FA8D6]">{{ $hub }}</span>
                @endforeach
            </div>
        </a>
    @endforeach
</div>
@endsection
