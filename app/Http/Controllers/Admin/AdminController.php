<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Booking;
use App\Models\Flight;
use App\Models\Log\ApiRequestLog;
use App\Models\Log\ApiUsage;
use App\Models\User;
use App\Models\Views\FlightSchedule;
use App\Models\Views\SalesReport;
use App\Models\Views\WalletSummary;
use App\Models\WalletTopup;
use App\Services\ActivityLogger;
use App\Services\AirLabsClient;
use App\Services\FlightSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/** Halaman admin: data dari database transaksi (pgsql) dan database log (pgsql_log). */
class AdminController extends Controller
{
    public function __construct(
        private AirLabsClient $airLabs,
        private FlightSyncService $sync,
        private ActivityLogger $activity,
    ) {}

    public function dashboard(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'revenue' => (int) SalesReport::query()->sum('pendapatan'),
                'bookings' => Booking::query()->count(),
                'flights' => Flight::query()->where('departure_at', '>', now())->count(),
                'airlines' => Airline::query()->active()->count(),
                'users' => User::query()->count(),
            ],
            'latest' => Booking::query()->with(['user', 'schedule'])->latest('id')->limit(5)->get(),
            'topAirlines' => SalesReport::query()
                ->selectRaw('airline_iata, airline_name, SUM(jumlah_penumpang) AS penumpang, SUM(pendapatan) AS pendapatan')
                ->groupBy('airline_iata', 'airline_name')
                ->orderByDesc('pendapatan')
                ->limit(5)
                ->get(),
            'apiUsage' => $this->safely(fn () => ApiUsage::query()->orderByDesc('bulan')->first()),
            'quota' => ['used' => $this->airLabs->usedThisMonth(), 'limit' => $this->airLabs->monthlyLimit()],
        ]);
    }

    public function airlines(): View
    {
        return view('admin.airlines', [
            'airlines' => Airline::query()
                ->with('country')
                ->withCount(['flights as upcoming_flights_count' => fn ($query) => $query->where('departure_at', '>', now())])
                ->orderBy('country_code')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function toggleAirline(Airline $airline): RedirectResponse
    {
        $airline->update(['is_active' => ! $airline->is_active]);
        $this->activity->log('admin.airline.toggled', $airline, ['is_active' => $airline->is_active]);

        return back()->with('success', __($airline->is_active ? 'messages.admin_airline_activated' : 'messages.admin_airline_deactivated', ['name' => $airline->name]));
    }

    public function updatePriceFactor(Request $request, Airline $airline): RedirectResponse
    {
        $data = $request->validate(['price_factor' => ['required', 'numeric', 'between:0.5,3']]);
        $airline->update(['price_factor' => round((float) $data['price_factor'], 2)]);
        $this->activity->log('admin.airline.price_factor', $airline, ['price_factor' => $airline->price_factor]);

        return back()->with('success', __('messages.admin_airline_factor_updated', [
            'name' => $airline->name,
            'factor' => number_format($airline->price_factor, 2, ',', '.'),
        ]));
    }

    public function flights(Request $request): View
    {
        $date = (string) $request->query('date', '');
        $source = (string) $request->query('source', '');

        return view('admin.flights', [
            'flights' => FlightSchedule::query()
                ->when($date !== '', fn ($query) => $query->where('flight_date', $date))
                ->when(in_array($source, ['airlabs', 'proyeksi', 'manual'], true), fn ($query) => $query->where('source', $source))
                ->orderBy('departure_at')
                ->where('departure_at', '>', now()->subHours(6))
                ->paginate(25)
                ->withQueryString(),
            'filters' => compact('date', 'source'),
            'syncAirports' => config('services.airlabs.sync_airports', []),
            'airports' => Airport::query()->whereNotNull('iata_code')->where('type', 'large_airport')->orderBy('iata_code')->get(['iata_code', 'municipality']),
            'isConfigured' => $this->airLabs->isConfigured(),
            'quota' => ['used' => $this->airLabs->usedThisMonth(), 'limit' => $this->airLabs->monthlyLimit()],
            'apiLogs' => $this->safely(fn () => ApiRequestLog::query()->latest('requested_at')->limit(8)->get(), collect()),
        ]);
    }

    public function syncFlights(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'airport' => ['required', 'string', 'size:3'],
            'pages' => ['nullable', 'integer', 'min:1', 'max:6'],
        ]);

        try {
            $result = $this->sync->syncAirport($data['airport'], isset($data['pages']) ? (int) $data['pages'] : null);
        } catch (Throwable $exception) {
            return back()->withErrors(['airlabs' => $exception->getMessage()]);
        }

        $this->activity->log('airlabs.sync', null, $result + ['source' => 'admin']);

        $total = $result['total'] !== null ? __('messages.admin_sync_total_of', ['total' => $result['total']]) : '';

        return back()->with('success', __('messages.admin_sync_flash', [
            'airport' => $result['airport'],
            'pages' => $result['pages'],
            'fetched' => $result['fetched'],
            'total' => $total,
            'saved' => $result['saved'],
            'projected' => $result['projected'],
            'skipped' => $result['skipped'],
        ]));
    }

    public function transactions(): View
    {
        return view('admin.transactions', [
            'transactions' => Booking::query()->with(['user', 'schedule'])->latest('id')->paginate(20, pageName: 'pesanan'),
            'topups' => WalletTopup::query()->with(['user', 'paymentMethod'])->latest('id')->paginate(10, pageName: 'topup'),
        ]);
    }

    public function users(): View
    {
        return view('admin.users', [
            'users' => User::query()->latest()->get(),
            'wallets' => WalletSummary::query()->get()->keyBy('user_id'),
        ]);
    }

    /**
     * Database log boleh mati tanpa membuat halaman admin error.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @param  T|null  $fallback
     * @return T|null
     */
    private function safely(callable $callback, mixed $fallback = null): mixed
    {
        try {
            return $callback();
        } catch (Throwable $exception) {
            report($exception);

            return $fallback;
        }
    }
}
