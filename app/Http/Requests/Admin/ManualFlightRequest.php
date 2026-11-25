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
            'airline_id' => 'maskapai',
            'flight_number' => 'nomor penerbangan',
            'departure_iata' => 'bandara asal',
            'arrival_iata' => 'bandara tujuan',
            'flight_date' => 'tanggal',
            'departure_time' => 'jam berangkat',
            'arrival_time' => 'jam tiba',
            'seats_total' => 'jumlah kursi',
            'base_price' => 'harga dasar',
            'repeat_days' => 'jumlah hari',
        ];
    }
}
