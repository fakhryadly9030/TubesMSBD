@extends('layouts.app')
@section('title', 'Daftar | AeroFind')

@section('content')
<div class="max-w-md mx-auto">
    <div class="bg-white/80 backdrop-blur-md p-8 rounded-3xl border-2 border-white shadow-xl">
        <div class="text-center mb-6">
            <img src="{{ asset('images/icon.svg') }}" alt="Logo" class="h-14 w-14 mx-auto mb-3">
            <h1 class="text-3xl font-bold text-[#7FA8D6]">Buat Akun</h1>
            <p class="text-slate-600 text-sm mt-1">Daftar gratis untuk mulai memesan tiket.</p>
        </div>

        <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
            @csrf
            @foreach([['name','Nama lengkap','text'],['email','Email','email'],['password','Password (min. 8 karakter)','password'],['password_confirmation','Ulangi password','password']] as [$field,$label,$type])
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">{{ $label }}</label>
                    <input type="{{ $type }}" name="{{ $field }}" value="{{ $type === 'password' ? '' : old($field) }}" required
                           class="w-full rounded-xl border-2 border-[#A8C6E7]/50 bg-white px-4 py-2.5 focus:outline-none focus:border-[#7FA8D6]">
                </div>
            @endforeach
            <button class="w-full bg-[#7FA8D6] hover:bg-[#6c96c6] text-white font-bold py-3 rounded-full shadow-md hover:shadow-lg transition">Daftar</button>
        </form>

        <p class="text-center text-sm text-slate-600 mt-6">
            Sudah punya akun? <a href="{{ route('login') }}" class="font-bold text-[#E0A93B] hover:underline">Masuk</a>
        </p>
    </div>
</div>
@endsection
