@extends('layouts.app')
@section('title', __('messages.auth_login_title'))

@section('content')
<div class="max-w-md mx-auto">
    <div class="bg-white/80 backdrop-blur-md p-8 rounded-3xl border-2 border-white shadow-xl">
        <div class="text-center mb-6">
            <img src="{{ asset('images/icon.svg') }}" alt="Logo" class="h-14 w-14 mx-auto mb-3">
            <h1 class="text-3xl font-bold text-[#7FA8D6]">{{ __('messages.auth_login_heading') }}</h1>
            <p class="text-slate-600 text-sm mt-1">{{ __('messages.auth_login_sub') }}</p>
        </div>

        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">{{ __('messages.auth_email') }}</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus
                       class="w-full rounded-xl border-2 border-[#A8C6E7]/50 bg-white px-4 py-2.5 focus:outline-none focus:border-[#7FA8D6]">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">{{ __('messages.auth_password') }}</label>
                <input type="password" name="password" required
                       class="w-full rounded-xl border-2 border-[#A8C6E7]/50 bg-white px-4 py-2.5 focus:outline-none focus:border-[#7FA8D6]">
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-[#A8C6E7] text-[#7FA8D6]"> {{ __('messages.auth_remember') }}
            </label>
            <button class="w-full bg-[#7FA8D6] hover:bg-[#6c96c6] text-white font-bold py-3 rounded-full shadow-md hover:shadow-lg transition">{{ __('messages.auth_login_btn') }}</button>
        </form>

        <p class="text-center text-sm text-slate-600 mt-6">
            {{ __('messages.auth_no_account') }} <a href="{{ route('register') }}" class="font-bold text-[#E0A93B] hover:underline">{{ __('messages.auth_register_link') }}</a>
        </p>
    </div>
</div>
@endsection
