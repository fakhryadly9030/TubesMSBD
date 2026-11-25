<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin') | AeroFind Admin</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/icon.svg') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gradient-to-b from-[#FFF7D6] via-[#FFF2B2]/60 to-[#A8C6E7]/40 min-h-screen text-slate-800">
@php
    $menu = [
        ['admin.dashboard', __('messages.admin_menu_dashboard'), 'M3 12l9-9 9 9M5 10v10h14V10'],
        ['admin.airlines', __('messages.admin_menu_airlines'), 'M12 19l9 2-9-18-9 18 9-2zm0 0v-8'],
        ['admin.flights', __('messages.admin_menu_flights'), 'M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z'],
        ['admin.transactions', __('messages.admin_menu_transactions'), 'M3 10h18M7 15h1m4 0h1M5 5h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z'],
        ['admin.users', __('messages.admin_menu_users'), 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-4.13a4 4 0 11-8 0 4 4 0 018 0zm6 0a3 3 0 11-6 0 3 3 0 016 0z'],
    ];
@endphp
<div class="min-h-screen flex flex-col md:flex-row">
    <aside class="md:w-64 md:min-h-screen bg-[#7FA8D6] text-white shadow-xl md:sticky md:top-0 md:h-screen flex flex-col">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-6 py-5 border-b border-white/20">
            <img src="{{ asset('images/icon.svg') }}" alt="Logo" class="h-9 w-9">
            <div class="font-bold text-xl">Aero<span class="text-[#FFE08A]">{{ __('messages.navbar_brand_sub') }}</span> <span class="text-xs font-semibold bg-white/25 rounded-full px-2 py-0.5 align-middle">{{ __('messages.navbar_admin') }}</span></div>
        </a>
        <nav class="flex md:flex-col gap-1 p-3 overflow-x-auto md:overflow-visible flex-1">
            @foreach($menu as [$route, $label, $icon])
                <a href="{{ route($route) }}"
                   class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs($route) ? 'bg-[#FFE08A] text-slate-700 shadow-sm' : 'hover:bg-white/20' }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}"/></svg>
                    {{ $label }}
                </a>
            @endforeach
        </nav>
        <div class="p-3 border-t border-white/20 text-sm space-y-2">
            <div class="flex items-center gap-1 bg-white/20 rounded-full p-1 w-fit mx-3">
                <a href="{{ route('lang.switch', 'id') }}"
                   class="px-3 py-1 rounded-full text-xs font-bold transition {{ app()->getLocale() === 'id' ? 'bg-[#FFE08A] text-slate-700 shadow-sm' : 'text-white hover:bg-white/20' }}">ID</a>
                <a href="{{ route('lang.switch', 'en') }}"
                   class="px-3 py-1 rounded-full text-xs font-bold transition {{ app()->getLocale() === 'en' ? 'bg-[#FFE08A] text-slate-700 shadow-sm' : 'text-white hover:bg-white/20' }}">EN</a>
            </div>
            <a href="{{ route('home') }}" class="block px-4 py-2 rounded-xl hover:bg-white/20 font-semibold">&larr; {{ __('messages.admin_back_site') }}</a>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="w-full text-left px-4 py-2 rounded-xl hover:bg-white/20 font-semibold">{{ __('messages.admin_logout') }} ({{ auth()->user()->name }})</button>
            </form>
        </div>
    </aside>

    <main class="flex-1 p-6 md:p-10 min-w-0">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-[#7FA8D6]">@yield('heading')</h1>
            <p class="text-slate-600 mt-1">@yield('subheading')</p>
        </div>
        @include('layouts.flash')
        @yield('content')
    </main>
</div>
</body>
</html>
