@extends('layouts.app')
@section('title', 'Profil | AeroFind')

@section('content')
@php
    $inputClass = 'w-full rounded-xl border-2 border-[#A8C6E7]/50 bg-white px-4 py-2.5 focus:outline-none focus:border-[#7FA8D6]';
    $cardClass = 'bg-white/80 backdrop-blur-md rounded-3xl border-2 border-white shadow-xl p-6';
@endphp
<div class="mb-8">
    <h1 class="text-3xl md:text-4xl font-bold text-[#7FA8D6]">Profil Saya</h1>
    <p class="text-slate-600 mt-2">Kelola data akun dan saldo kamu.</p>
</div>

<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <form method="POST" action="{{ route('profile.update') }}" class="{{ $cardClass }} space-y-4">
            @csrf
            @method('PUT')
            <h2 class="text-xl font-bold text-slate-700">Data diri</h2>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Nama lengkap</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="{{ $inputClass }}">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="{{ $inputClass }}">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Nomor telepon</label>
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="{{ $inputClass }}">
            </div>
            <button class="bg-[#7FA8D6] hover:bg-[#6c96c6] text-white font-bold px-8 py-2.5 rounded-full shadow-md transition">Simpan</button>
        </form>

        <form method="POST" action="{{ route('profile.password') }}" class="{{ $cardClass }} space-y-4">
            @csrf
            @method('PUT')
            <h2 class="text-xl font-bold text-slate-700">Ganti password</h2>
            @foreach([['current_password', 'Password saat ini'], ['password', 'Password baru (min. 8 karakter)'], ['password_confirmation', 'Ulangi password baru']] as [$field, $label])
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">{{ $label }}</label>
                    <input type="password" name="{{ $field }}" required class="{{ $inputClass }}">
                </div>
            @endforeach
            <button class="bg-[#7FA8D6] hover:bg-[#6c96c6] text-white font-bold px-8 py-2.5 rounded-full shadow-md transition">Ganti password</button>
        </form>
    </div>

    <aside class="{{ $cardClass }} h-fit space-y-4">
        <h2 class="text-xl font-bold text-slate-700">Saldo</h2>
        <p class="text-3xl font-bold text-[#E0A93B]">{{ \App\Support\DummyData::rupiah($user->balance) }}</p>
        <form method="POST" action="{{ route('profile.topup') }}" class="space-y-3">
            @csrf
            <label class="block text-sm font-semibold text-slate-700">Isi saldo (min. Rp 10.000)</label>
            <input type="number" name="amount" min="10000" max="10000000" step="1000" value="{{ old('amount', 100000) }}" required class="{{ $inputClass }}">
            <div class="flex flex-wrap gap-2 text-xs">
                @foreach([100000, 500000, 1000000] as $preset)
                    <button type="button" onclick="this.closest('form').amount.value = {{ $preset }}" class="bg-[#A8C6E7]/30 text-[#7FA8D6] font-bold px-3 py-1 rounded-full hover:bg-[#A8C6E7]/50">{{ \App\Support\DummyData::rupiah($preset) }}</button>
                @endforeach
            </div>
            <button class="w-full bg-[#E0A93B] hover:bg-[#cf9a2f] text-white font-bold py-2.5 rounded-full shadow-md transition">Isi saldo</button>
            <p class="text-xs text-slate-500">Simulasi: saldo langsung bertambah tanpa pembayaran nyata.</p>
        </form>
    </aside>
</div>
@endsection
