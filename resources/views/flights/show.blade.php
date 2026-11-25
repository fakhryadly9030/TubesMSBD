@extends('layouts.app')
@section('title', __('messages.flight_show_title', ['flight' => $flight->flight_iata]))

@section('content')
<a href="{{ route('flights.index', ['from' => $flight->dep_iata, 'to' => $flight->arr_iata, 'date' => $flight->flight_date->toDateString()]) }}" class="text-sm font-semibold text-[#7FA8D6] hover:underline">&larr; {{ __('messages.flight_show_back') }}</a>
<h1 class="text-3xl font-bold text-[#7FA8D6] mt-3 mb-6">{{ __('messages.flight_show_heading') }}</h1>

<div class="mb-6">
    <x-flight-card :flight="$flight" :action="false" />
</div>

<div class="grid md:grid-cols-4 gap-3 mb-8 text-sm" data-flight-id="{{ $flight->id }}">
    @foreach([
        [__('messages.flight_show_date'), $flight->departureLocal()->translatedFormat('l, d F Y')],
        [__('messages.flight_show_terminal_gate'), ($flight->dep_terminal ? 'T'.$flight->dep_terminal : '-').' / '.($flight->dep_gate ?: '-')],
        [__('messages.flight_show_source'), $flight->isRealtime() ? __('messages.flight_show_source_realtime') : __('messages.flight_show_source_projected')],
        [__('messages.flight_show_last_synced'), $flight->last_synced_at ? $flight->last_synced_at->setTimezone('Asia/Jakarta')->format('d M H:i').' WIB' : '-'],
    ] as [$label, $value])
        <div class="bg-white/70 rounded-2xl border-2 border-white p-4">
            <p class="text-xs text-slate-500">{{ $label }}</p>
            <p class="font-semibold text-slate-700">{{ $value }}</p>
        </div>
    @endforeach
    <p class="md:col-span-4 text-xs text-orange-600 font-semibold" data-estimated></p>
</div>

@if($flight->bisa_dipesan)
<form method="GET" action="{{ route('booking.create', $flight->id) }}" class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-4">
        <h2 class="text-xl font-bold text-slate-700">{{ __('messages.flight_show_cabin_class') }}</h2>
        @foreach($classes as $class)
            <label class="block cursor-pointer">
                <input type="radio" name="class" value="{{ $class->code }}" class="peer sr-only" @checked($loop->first)>
                <div class="bg-white/80 rounded-2xl border-2 border-white peer-checked:border-[#7FA8D6] peer-checked:bg-[#A8C6E7]/20 shadow-md p-5 flex items-center justify-between transition">
                    <div>
                        <p class="font-bold text-slate-700">{{ $class->localizedLabel() }}</p>
                        <p class="text-sm text-slate-500">{{ $class->localizedPerk() }}</p>
                    </div>
                    <p class="text-xl font-bold text-[#E0A93B]">{{ \App\Support\Format::rupiah($class->price) }}<span class="text-xs text-slate-400 font-medium"> {{ __('messages.flight_show_per_person') }}</span></p>
                </div>
            </label>
        @endforeach
        <p class="text-xs text-slate-500">{!! __('messages.flight_show_price_note') !!}</p>
    </div>

    <div class="bg-white/80 backdrop-blur-md rounded-3xl border-2 border-white shadow-xl p-6 h-fit">
        <h2 class="text-xl font-bold text-slate-700 mb-4">{{ __('messages.flight_show_passengers') }}</h2>
        <label class="block text-sm font-semibold text-slate-700 mb-1">{{ __('messages.flight_show_passenger_count') }}</label>
        <select name="qty" class="w-full rounded-xl border-2 border-[#A8C6E7]/50 bg-white px-3 py-2.5 mb-5 focus:outline-none focus:border-[#7FA8D6]">
            @for($i = 1; $i <= min(5, $flight->seats_available); $i++)<option value="{{ $i }}">{{ __('messages.flight_show_person_unit', ['count' => $i]) }}</option>@endfor
        </select>
        <button class="w-full bg-[#7FA8D6] hover:bg-[#6c96c6] text-white font-bold py-3 rounded-full shadow-md hover:shadow-lg transition">{{ __('messages.flight_show_continue') }}</button>
    </div>
</form>
@else
    <div class="bg-white/80 rounded-2xl border-2 border-white p-6 text-slate-600">{{ __('messages.flight_show_unbookable') }}</div>
@endif

@if($statusHistory->isNotEmpty())
    <h2 class="text-xl font-bold text-slate-700 mt-10 mb-3">{{ __('messages.flight_show_status_history') }}</h2>
    <ul class="bg-white/80 rounded-2xl border-2 border-white divide-y divide-[#A8C6E7]/30 text-sm">
        @foreach($statusHistory as $log)
            <li class="px-5 py-3 flex justify-between">
                <span>{{ $log->old_status }} &rarr; <b>{{ $log->new_status }}</b>@if($log->new_delay_minutes) ({{ __('messages.flight_show_delay_label', ['minutes' => $log->new_delay_minutes]) }})@endif</span>
                <span class="text-slate-500">{{ $log->recorded_at->setTimezone('Asia/Jakarta')->format('d M H:i') }} WIB</span>
            </li>
        @endforeach
    </ul>
@endif
@endsection

@push('scripts')
    @include('partials.realtime-status')
@endpush
