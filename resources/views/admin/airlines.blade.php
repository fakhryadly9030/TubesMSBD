@extends('layouts.admin')
@section('title', __('messages.admin_airlines_title'))
@section('heading', __('messages.admin_airlines_title'))
@section('subheading', __('messages.admin_airlines_sub'))

@section('content')
<div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-[#A8C6E7]/20 text-slate-600 text-left">
            <tr><th class="px-6 py-3 font-semibold">{{ __('messages.admin_col_airline') }}</th><th class="px-6 py-3 font-semibold">{{ __('messages.admin_col_iata_icao') }}</th><th class="px-6 py-3 font-semibold">{{ __('messages.admin_col_country') }}</th><th class="px-6 py-3 font-semibold">{{ __('messages.admin_col_upcoming') }}</th><th class="px-6 py-3 font-semibold">{{ __('messages.admin_col_price_factor') }}</th><th class="px-6 py-3 font-semibold text-right">{{ __('messages.admin_col_actions') }}</th></tr>
        </thead>
        <tbody class="divide-y divide-[#A8C6E7]/30">
            @foreach($airlines as $airline)
                <tr class="hover:bg-[#FFF7D6]/60 {{ $airline->is_active ? '' : 'opacity-50' }}">
                    <td class="px-6 py-3">
                        <div class="flex items-center gap-3">
                            <x-airline-logo :code="$airline->iata_code" :logo="$airline->logo_url" :name="$airline->name" size="h-9 w-14" />
                            <span class="font-bold text-slate-700">{{ $airline->name }}</span>
                        </div>
                    </td>
                    <td class="px-6 py-3">{{ $airline->iata_code }} / {{ $airline->icao_code ?? '-' }}</td>
                    <td class="px-6 py-3">{{ $airline->country->localizedName() }}</td>
                    <td class="px-6 py-3">{{ $airline->upcoming_flights_count }}</td>
                    <td class="px-6 py-3">
                        <form method="POST" action="{{ route('admin.airlines.price-factor', $airline->iata_code) }}" class="flex items-center gap-1">@csrf
                            <input type="number" name="price_factor" step="0.05" min="0.5" max="3" value="{{ number_format($airline->price_factor, 2, '.', '') }}" aria-label="{{ __('messages.admin_col_price_factor') }} {{ $airline->name }}"
                                   class="w-20 rounded-lg border-2 border-[#A8C6E7]/50 bg-white px-2 py-1 text-sm focus:outline-none focus:border-[#7FA8D6]">
                            <button class="text-xs font-semibold text-[#7FA8D6] hover:underline">{{ __('messages.admin_btn_save') }}</button>
                        </form>
                    </td>
                    <td class="px-6 py-3 text-right whitespace-nowrap">
                        <a href="{{ route('airlines.show', $airline->iata_code) }}" class="text-[#7FA8D6] font-semibold hover:underline">{{ __('messages.admin_btn_view') }}</a>
                        <span class="text-slate-300 mx-1">|</span>
                        <form method="POST" action="{{ route('admin.airlines.toggle', $airline->iata_code) }}" class="inline">@csrf
                            <button class="font-semibold hover:underline {{ $airline->is_active ? 'text-rose-500' : 'text-emerald-600' }}">{{ $airline->is_active ? __('messages.admin_btn_deactivate') : __('messages.admin_btn_activate') }}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection