@extends('layouts.admin')
@section('title', $flight->exists ? __('messages.admin_flight_edit_title') : __('messages.admin_flight_create_title'))
@section('heading', $flight->exists ? __('messages.admin_flight_edit_heading', ['flight' => $flight->flight_iata]) : __('messages.admin_flight_create_heading'))
@section('subheading', __('messages.admin_flight_form_sub'))

@section('content')
@php
    $field = 'w-full rounded-xl border-2 border-[#A8C6E7]/50 bg-white px-4 py-2.5 focus:outline-none focus:border-[#7FA8D6]';
    $label = 'block text-sm font-semibold text-slate-700 mb-1';
    $value = fn (string $key) => old($key, $values[$key] ?? null);
@endphp
<form method="POST" action="{{ $flight->exists ? route('admin.flights.update', $flight->id) : route('admin.flights.store') }}"
      class="bg-white/80 backdrop-blur-md rounded-3xl border-2 border-white shadow-xl p-6 md:p-8 max-w-4xl space-y-6">
    @csrf
    @if($flight->exists) @method('PUT') @endif

    <div class="grid md:grid-cols-3 gap-4">
        <div class="md:col-span-2">
            <label class="{{ $label }}" for="airline_id">{{ __('messages.admin_field_airline') }}</label>
            <select id="airline_id" name="airline_id" required class="{{ $field }}">
                <option value="">{{ __('messages.admin_choose_airline') }}</option>
                @foreach($airlines as $airline)
                    <option value="{{ $airline->id }}" @selected((int) $value('airline_id') === $airline->id)>{{ $airline->name }} ({{ $airline->iata_code }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="{{ $label }}" for="flight_number">{{ __('messages.admin_field_flight_number') }}</label>
            <input id="flight_number" name="flight_number" value="{{ $value('flight_number') }}" required maxlength="5" placeholder="{{ __('messages.admin_flight_number_placeholder') }}" class="{{ $field }}">
        </div>
    </div>

    <div class="grid md:grid-cols-2 gap-4">
        @foreach(['departure_iata' => __('messages.admin_field_dep_airport'), 'arrival_iata' => __('messages.admin_field_arr_airport')] as $name => $text)
            <div>
                <label class="{{ $label }}" for="{{ $name }}">{{ $text }}</label>
                <select id="{{ $name }}" name="{{ $name }}" required class="{{ $field }}">
                    <option value="">{{ __('messages.admin_choose_airport') }}</option>
                    @foreach($airports->groupBy('iso_country') as $country => $list)
                        <optgroup label="{{ $country }}">
                            @foreach($list as $airport)
                                <option value="{{ $airport->iata_code }}" @selected($value($name) === $airport->iata_code)>
                                    {{ $airport->municipality ?: $airport->name }} ({{ $airport->iata_code }}) &middot; {{ \App\Support\AirportTimezone::label($airport->timezone) }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
        @endforeach
    </div>

    <div class="grid md:grid-cols-4 gap-4">
        <div>
            <label class="{{ $label }}" for="flight_date">{{ __('messages.admin_field_date') }}</label>
            <input id="flight_date" type="date" name="flight_date" value="{{ $value('flight_date') }}" required class="{{ $field }}">
        </div>
        <div>
            <label class="{{ $label }}" for="departure_time">{{ __('messages.admin_field_dep_time') }}</label>
            <input id="departure_time" type="time" name="departure_time" value="{{ $value('departure_time') }}" required class="{{ $field }}">
        </div>
        <div>
            <label class="{{ $label }}" for="arrival_time">{{ __('messages.admin_field_arr_time') }}</label>
            <input id="arrival_time" type="time" name="arrival_time" value="{{ $value('arrival_time') }}" required class="{{ $field }}">
        </div>
        @unless($flight->exists)
            <div>
                <label class="{{ $label }}" for="repeat_days">{{ __('messages.admin_field_repeat_days') }}</label>
                <select id="repeat_days" name="repeat_days" class="{{ $field }}">
                    @foreach([1 => __('messages.admin_repeat_1'), 3 => __('messages.admin_repeat_n', ['days' => 3]), 7 => __('messages.admin_repeat_n', ['days' => 7]), 14 => __('messages.admin_repeat_n', ['days' => 14]), 30 => __('messages.admin_repeat_n', ['days' => 30])] as $days => $text)
                        <option value="{{ $days }}" @selected((int) old('repeat_days', 1) === $days)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
        @endunless
    </div>
    <p class="text-xs text-slate-500 -mt-3">{{ __('messages.admin_overnight_note') }}</p>

    <div class="grid md:grid-cols-4 gap-4">
        <div>
            <label class="{{ $label }}" for="aircraft_icao">{{ __('messages.admin_field_aircraft') }}</label>
            <input id="aircraft_icao" name="aircraft_icao" value="{{ $value('aircraft_icao') }}" maxlength="6" placeholder="A320, B738, AT72" list="aircraft-list" class="{{ $field }}">
            <datalist id="aircraft-list">
                @foreach(['A320', 'A20N', 'A321', 'A330', 'B738', 'B38M', 'B739', 'B77W', 'AT72', 'AT76', 'DH8D'] as $type)<option value="{{ $type }}">@endforeach
            </datalist>
        </div>
        <div>
            <label class="{{ $label }}" for="seats_total">{{ __('messages.admin_field_seats') }}</label>
            <input id="seats_total" type="number" name="seats_total" min="1" max="600" value="{{ $value('seats_total') }}" required class="{{ $field }}">
            @if($flight->exists)
                <p class="text-xs text-slate-500 mt-1">{{ __('messages.admin_seats_sold', ['count' => $flight->seats_total - $flight->seats_available]) }}</p>
            @endif
        </div>
        <div>
            <label class="{{ $label }}" for="base_price">{{ __('messages.admin_field_base_price') }}</label>
            <input id="base_price" type="number" name="base_price" min="100000" step="1000" value="{{ $value('base_price') }}" placeholder="{{ __('messages.admin_base_price_placeholder') }}" class="{{ $field }}">
        </div>
        <div>
            <label class="{{ $label }}" for="status">{{ __('messages.admin_field_status') }}</label>
            <select id="status" name="status" class="{{ $field }}">
                <option value="scheduled" @selected($value('status') === 'scheduled')>{{ __('messages.admin_status_scheduled') }}</option>
                <option value="cancelled" @selected($value('status') === 'cancelled')>{{ __('messages.admin_status_cancelled') }}</option>
            </select>
        </div>
    </div>
    @if($flight->exists)
        <p class="text-xs text-rose-600 -mt-3">{!! __('messages.admin_cancel_sp_note') !!}</p>
    @endif

    <div class="flex flex-wrap gap-3 pt-2">
        <button class="bg-[#7FA8D6] hover:bg-[#6c96c6] text-white font-bold px-8 py-3 rounded-full shadow-md transition">{{ $flight->exists ? __('messages.admin_btn_save_changes') : __('messages.admin_btn_save_schedule') }}</button>
        <a href="{{ route('admin.flights', ['source' => 'manual']) }}" class="bg-white/80 text-[#7FA8D6] font-bold px-8 py-3 rounded-full shadow-sm">{{ __('messages.admin_btn_cancel') }}</a>
    </div>
</form>
@endsection