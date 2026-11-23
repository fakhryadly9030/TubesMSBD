@extends('layouts.admin')
@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('subheading', 'Ringkasan aktivitas AeroFind.')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
    @foreach([
        ['Pendapatan', \App\Support\DummyData::rupiah($stats['revenue']), 'text-[#E0A93B]'],
        ['Transaksi', $stats['bookings'], 'text-[#7FA8D6]'],
        ['Penerbangan', $stats['flights'], 'text-[#7FA8D6]'],
        ['Maskapai', $stats['airlines'], 'text-[#7FA8D6]'],
        ['Pengguna', $stats['users'], 'text-[#7FA8D6]'],
    ] as [$label, $value, $color])
        <div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md p-5">
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">{{ $label }}</p>
            <p class="text-2xl font-bold mt-1 {{ $color }}">{{ $value }}</p>
        </div>
    @endforeach
</div>

<div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md overflow-hidden">
    <div class="px-6 py-4 flex justify-between items-center border-b border-[#A8C6E7]/40">
        <h2 class="font-bold text-slate-700">Transaksi terbaru</h2>
        <a href="{{ route('admin.transactions') }}" class="text-sm font-semibold text-[#7FA8D6] hover:underline">Lihat semua</a>
    </div>
    @include('admin._transactions-table', ['transactions' => $latest])
</div>
<p class="text-xs text-slate-500 mt-4">Data masih contoh (tahap UI).</p>
@endsection
