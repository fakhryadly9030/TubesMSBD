<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\SeatClass;
use App\Models\Views\FlightSchedule;
use App\Services\BookingService;
use App\Services\TransactionExpiry;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Alur tiket: pilih kelas -> isi data penumpang (kursi ditahan 15 menit)
 * -> bayar pakai saldo -> e-tiket. Semua tersimpan di PostgreSQL.
 */
class BookingController extends Controller
{
    public function __construct(
        private BookingService $bookings,
        private TransactionExpiry $expiry,
    ) {}

    public function index(Request $request): View
    {
        $this->expiry->run();

        return view('booking.index', [
            'bookings' => $request->user()->bookings()
                ->with(['schedule', 'seatClass'])
                ->latest('id')
                ->paginate(10),
        ]);
    }

    public function create(Request $request, int $id): View|RedirectResponse
    {
        $flight = FlightSchedule::query()->findOrFail($id);

        if (! $flight->bisa_dipesan) {
            return redirect()->route('flights.show', $flight->id)
                ->withErrors(['booking' => __('messages.booking_err_unbookable')]);
        }

        $seatClass = SeatClass::query()->find($request->query('class')) ?? SeatClass::query()->ordered()->firstOrFail();
        $qty = max(1, min(BookingService::MAX_PASSENGERS, (int) $request->query('qty', 1), $flight->seats_available));
        $pricePerPax = (int) DB::scalar('SELECT fn_harga_tiket(?, ?)', [$flight->id, $seatClass->code]);

        return view('booking.create', [
            'flight' => $flight,
            'seatClass' => $seatClass,
            'qty' => $qty,
            'pricePerPax' => $pricePerPax,
            'total' => $pricePerPax * $qty,
        ]);
    }

    public function store(Request $request, int $id): RedirectResponse
    {
        $flight = FlightSchedule::query()->findOrFail($id);

        $data = $request->validate([
            'class' => ['required', Rule::exists('seat_classes', 'code')],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['required', 'string', 'max:20'],
            'passengers' => ['required', 'array', 'min:1', 'max:'.BookingService::MAX_PASSENGERS],
            'passengers.*.name' => ['required', 'string', 'max:100'],
            'passengers.*.id_number' => ['required', 'string', 'max:30'],
        ]);

        try {
            $booking = $this->bookings->create(
                $request->user(),
                $flight->id,
                $data['class'],
                array_values($data['passengers']),
                $data['contact_email'],
                $data['contact_phone'],
            );
        } catch (BusinessRuleException $exception) {
            return back()->withInput()->withErrors(['booking' => $exception->getMessage()]);
        }

        return redirect()->route('booking.payment', $booking->booking_code)
            ->with('success', __('messages.booking_flash_held', ['time' => $booking->expires_at->setTimezone('Asia/Jakarta')->format('H:i')]));
    }

    public function payment(Request $request, string $code): View|RedirectResponse
    {
        $this->expiry->run();
        $booking = $this->findOwned($request, $code);

        if ($booking->isPaid()) {
            return redirect()->route('booking.success', $booking->booking_code);
        }

        if (! $booking->isPending()) {
            return redirect()->route('booking.index')->withErrors(['booking' => __('messages.booking_err_not_pending', ['code' => $booking->booking_code, 'status' => $booking->statusLabel()])]);
        }

        return view('booking.payment', ['booking' => $booking->load(['schedule', 'seatClass', 'passengers'])]);
    }

    public function pay(Request $request, string $code): RedirectResponse
    {
        $booking = $this->findOwned($request, $code);

        try {
            $this->bookings->pay($request->user(), $booking);
        } catch (BusinessRuleException $exception) {
            return back()->withErrors(['balance' => $exception->getMessage()]);
        }

        return redirect()->route('booking.success', $booking->booking_code)
            ->with('success', __('messages.booking_flash_paid'));
    }

    public function success(Request $request, string $code): View
    {
        $booking = $this->findOwned($request, $code);
        abort_unless($booking->isPaid(), 404);

        return view('booking.success', [
            'booking' => $booking->load(['schedule', 'seatClass', 'passengers', 'histories']),
            'refundEstimate' => $booking->refundEstimate(),
        ]);
    }

    public function cancel(Request $request, string $code): RedirectResponse
    {
        $booking = $this->findOwned($request, $code);

        try {
            $refund = $this->bookings->cancel($request->user(), $booking);
        } catch (BusinessRuleException $exception) {
            return back()->withErrors(['booking' => $exception->getMessage()]);
        }

        return redirect()->route('booking.index')->with(
            'success',
            $refund > 0
                ? __('messages.booking_flash_cancelled_refund', ['code' => $booking->booking_code, 'amount' => Format::rupiah($refund)])
                : __('messages.booking_flash_cancelled', ['code' => $booking->booking_code])
        );
    }

    private function findOwned(Request $request, string $code): Booking
    {
        return $request->user()->bookings()->where('booking_code', strtoupper($code))->firstOrFail();
    }
}
