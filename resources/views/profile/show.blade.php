@extends('layouts.app')
@section('title', __('messages.profile_title'))

@section('content')
@php
    $inputClass = 'w-full rounded-xl border-2 border-[#A8C6E7]/50 bg-white px-4 py-2.5 focus:outline-none focus:border-[#7FA8D6]';
    $cardClass = 'bg-white/80 backdrop-blur-md rounded-3xl border-2 border-white shadow-xl p-6';
@endphp
<div class="mb-8">
    <h1 class="text-3xl md:text-4xl font-bold text-[#7FA8D6]">{{ __('messages.profile_heading') }}</h1>
    <p class="text-slate-600 mt-2">{{ __('messages.profile_sub') }}</p>
</div>

<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <form method="POST" action="{{ route('profile.update') }}" class="{{ $cardClass }} space-y-4">
            @csrf
            @method('PUT')
            <h2 class="text-xl font-bold text-slate-700">{{ __('messages.profile_info_heading') }}</h2>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">{{ __('messages.profile_name') }}</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="{{ $inputClass }}">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">{{ __('messages.profile_email') }}</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="{{ $inputClass }}">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">{{ __('messages.profile_phone') }}</label>
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="{{ $inputClass }}">
            </div>
            <button class="bg-[#7FA8D6] hover:bg-[#6c96c6] text-white font-bold px-8 py-2.5 rounded-full shadow-md transition">{{ __('messages.profile_save_btn') }}</button>
        </form>

        <form method="POST" action="{{ route('profile.password') }}" class="{{ $cardClass }} space-y-4">
            @csrf
            @method('PUT')
            <h2 class="text-xl font-bold text-slate-700">{{ __('messages.profile_password_heading') }}</h2>
            @foreach([['current_password', __('messages.profile_current_password')], ['password', __('messages.profile_new_password')], ['password_confirmation', __('messages.profile_confirm_password')]] as [$field, $label])
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">{{ $label }}</label>
                    <input type="password" name="{{ $field }}" required class="{{ $inputClass }}">
                </div>
            @endforeach
            <button class="bg-[#7FA8D6] hover:bg-[#6c96c6] text-white font-bold px-8 py-2.5 rounded-full shadow-md transition">{{ __('messages.profile_password_btn') }}</button>
        </form>
    </div>

    <aside class="space-y-6">
        <div class="{{ $cardClass }} space-y-4">
            <h2 class="text-xl font-bold text-slate-700">{{ __('messages.profile_balance_heading') }}</h2>
            <p class="text-3xl font-bold text-[#E0A93B]">{{ \App\Support\Format::rupiah($user->balance) }}</p>
            <a href="{{ route('wallet.index') }}" class="block text-center w-full bg-[#E0A93B] hover:bg-[#cf9a2f] text-white font-bold py-2.5 rounded-full shadow-md transition">{!! __('messages.profile_topup_ledger_btn') !!}</a>
            <p class="text-xs text-slate-500">{{ __('messages.profile_balance_note') }}</p>
        </div>

        <div class="{{ $cardClass }} space-y-3">
            <h2 class="text-xl font-bold text-slate-700">{{ __('messages.profile_recent_bookings') }}</h2>
            @forelse($recentBookings as $booking)
                <a href="{{ route($booking->isPaid() ? 'booking.success' : 'booking.payment', $booking->booking_code) }}" class="block text-sm hover:bg-[#A8C6E7]/20 rounded-xl p-2 -mx-2">
                    <p class="font-semibold text-slate-700">{{ $booking->schedule->dep_iata }} &rarr; {{ $booking->schedule->arr_iata }} &middot; {{ $booking->booking_code }}</p>
                    <p class="text-xs text-slate-500">{{ $booking->schedule->departureLocal()->translatedFormat('d M Y, H:i') }} &middot; {{ $booking->statusLabel() }}</p>
                </a>
            @empty
                <p class="text-sm text-slate-500">{{ __('messages.profile_no_bookings') }}</p>
            @endforelse
            <a href="{{ route('booking.index') }}" class="text-sm font-semibold text-[#7FA8D6] hover:underline">{{ __('messages.profile_all_bookings') }} &rarr;</a>
        </div>
    </aside>
</div>
@endsection
