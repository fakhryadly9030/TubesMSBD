<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi form jadwal penerbangan manual (admin). */
class ManualFlightRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $isCreating = $this->isMethod('post');

        return [
            'airline_id' => ['required', Rule::exists('airlines', 'id')],
            'flight_number' => ['required', 'string', 'max:5', 'regex:/^[0-9A-Za-z]+$/'],
            'departure_iata' => ['required', 'string', 'size:3', Rule::exists('airports', 'iata_code')],
            'arrival_iata' => ['required', 'string', 'size:3', 'different:departure_iata', Rule::exists('airports', 'iata_code')],
            'flight_date' => ['required', 'date', $isCreating ? 'after_or_equal:today' : 'date'],
            'departure_time' => ['required', 'date_format:H:i'],
            'arrival_time' => ['required', 'date_format:H:i'],
            'aircraft_icao' => ['nullable', 'string', 'max:6'],
            'seats_total' => ['required', 'integer', 'min:1', 'max:600'],
            'base_price' => ['nullable', 'integer', 'min:100000', 'max:50000000'],
            'status' => ['required', Rule::in(['scheduled', 'cancelled'])],
            'repeat_days' => [$isCreating ? 'required' : 'nullable', 'integer', 'min:1', 'max:30'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'airline_id' => __('messages.attr_airline_id'),
            'flight_number' => __('messages.attr_flight_number'),
            'departure_iata' => __('messages.attr_departure_iata'),
            'arrival_iata' => __('messages.attr_arrival_iata'),
            'flight_date' => __('messages.attr_flight_date'),
            'departure_time' => __('messages.attr_departure_time'),
            'arrival_time' => __('messages.attr_arrival_time'),
            'seats_total' => __('messages.attr_seats_total'),
            'base_price' => __('messages.attr_base_price'),
            'repeat_days' => __('messages.attr_repeat_days'),
        ];
    }
}
