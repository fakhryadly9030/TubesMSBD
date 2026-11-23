@extends('layouts.app')
@section('title', 'Pembayaran | AeroFind')

@section('content')
@php $f = $booking['flight']; @endphp
<h1 class="text-3xl font-bold text-[#7FA8D6] mb-1">Pembayaran</h1>
<p class="text-slate-600 mb-6">Kode pesanan <span class="font-bold text-slate-800">{{ $booking['code'] }}</span></p>

<div class="grid lg:grid-cols-3 gap-6">
    <form method="POST" action="{{ route('booking.pay', $booking['code']) }}" class="lg:col-span-2 space-y-4">
        @csrf
        <h2 class="text-xl font-bold text-slate-700">Metode pembayaran</h2>
        @foreach([['Transfer Bank','Virtual account BCA, BNI, Mandiri, BRI'],['E-Wallet','GoPay, OVO, DANA, ShopeePay'],['Kartu Kredit','Visa, Mastercard, JCB']] as [$method,$desc])
            <label class="block cursor-pointer">
                <input type="radio" name="method" value="{{ $method }}" class="peer sr-only" required @checked($loop->first)>
                <div class="bg-white/80 rounded-2xl border-2 border-white peer-checked:border-[#7FA8D6] peer-checked:bg-[#A8C6E7]/20 shadow-md p-5 transition">
                    <p class="font-bold text-slate-700">{{ $method }}</p>
                    <p class="text-sm text-slate-500">{{ $desc }}</p>
                </div>
            </label>
        @endforeach
        <p class="text-xs text-slate-500">Tahap UI: pembayaran masih simulasi, tombol di bawah langsung menandai pesanan lunas.</p>
        <button class="bg-[#E0A93B] hover:bg-[#cf9a2f] text-white font-bold px-8 py-3 rounded-full shadow-md hover:shadow-lg transition">Bayar {{ \App\Support\DummyData::rupiah($booking['total']) }}</button>
    </form>

    <aside class="bg-white/80 backdrop-blur-md rounded-3xl border-2 border-white shadow-xl p-6 h-fit space-y-3 text-sm">
        <h2 class="text-xl font-bold text-slate-700">Rincian</h2>
        <p><span class="font-bold text-[#7FA8D6]">{{ $f['from'] }}</span> &rarr; <span class="font-bold text-[#7FA8D6]">{{ $f['to'] }}</span> &middot; {{ $f['airline']['name'] }} {{ $f['number'] }}</p>
        <p class="text-slate-600">{{ $f['depart']->translatedFormat('d F Y, H:i') }} &middot; {{ $booking['class_label'] }}</p>
        <ul class="list-disc ml-5 text-slate-600">
            @foreach($booking['passengers'] as $p)<li>{{ $p['name'] }}</li>@endforeach
        </ul>
        <div class="border-t border-[#A8C6E7]/40 pt-3 flex justify-between text-lg"><span class="font-bold">Total</span><span class="font-bold text-[#E0A93B]">{{ \App\Support\DummyData::rupiah($booking['total']) }}</span></div>
        <form method="POST" action="{{ route('booking.cancel', $booking['code']) }}" onsubmit="return confirm('Batalkan pesanan ini?')">@csrf
            <button class="text-rose-500 hover:underline text-xs font-semibold">Batalkan pesanan</button>
        </form>
    </aside>
</div>
@endsection
