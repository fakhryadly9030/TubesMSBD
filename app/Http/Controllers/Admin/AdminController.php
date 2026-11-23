<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\DummyData;

/** Halaman admin (tahap UI: data contoh, nanti diganti Eloquent). */
class AdminController extends Controller
{
    public function dashboard()
    {
        $transactions = DummyData::transactions();

        return view('admin.dashboard', [
            'stats' => [
                'revenue' => $transactions->where('status', 'Lunas')->sum('total'),
                'bookings' => $transactions->count(),
                'flights' => DummyData::flights()->count(),
                'airlines' => DummyData::airlines()->count(),
                'users' => User::count(),
            ],
            'latest' => $transactions->take(5),
        ]);
    }

    public function airlines()
    {
        return view('admin.airlines', [
            'airlines' => DummyData::airlines(),
            'airports' => DummyData::airports(),
        ]);
    }

    public function flights()
    {
        return view('admin.flights', [
            'flights' => DummyData::flights(),
            'airlines' => DummyData::airlines(),
            'airports' => DummyData::airports(),
        ]);
    }

    public function transactions()
    {
        return view('admin.transactions', ['transactions' => DummyData::transactions()]);
    }

    public function users()
    {
        return view('admin.users', ['users' => User::latest()->get()]);
    }
}
