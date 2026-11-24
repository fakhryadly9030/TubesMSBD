<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\DummyData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Alur tiket: isi data penumpang -> pembayaran -> e-ticket.
 * Sementara pesanan disimpan di session; nanti dipindah ke tabel bookings (PostgreSQL).
 */
class BookingController extends Controller
{
    public function index()
    {
        return view('booking.index', [
            'bookings' => collect(session('bookings', []))->sortByDesc('created_at')->map(fn ($b) => $this->hydrate($b)),
        ]);
    }

    public function create(Request $request, int $id)
    {
        $date = $request->query('date', now()->addDay()->toDateString());
        $flight = DummyData::flight($id, $date) ?? abort(404);
        $classes = DummyData::seatClasses();
        $class = array_key_exists($request->query('class'), $classes) ? $request->query('class') : 'economy';
        $qty = max(1, min(5, (int) $request->query('qty', 1)));

        return view('booking.create', [
            'flight' => $flight,
            'date' => $date,
            'class' => $class,
            'classInfo' => $classes[$class],
            'qty' => $qty,
            'total' => (int) round($flight['price'] * $classes[$class]['multiplier'] * $qty),
        ]);
    }

    public function store(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'class' => ['required', 'in:economy,premium,business'],
            'contact_email' => ['required', 'email'],
            'contact_phone' => ['required', 'string', 'max:20'],
            'passengers' => ['required', 'array', 'min:1', 'max:5'],
            'passengers.*.name' => ['required', 'string', 'max:100'],
            'passengers.*.id_number' => ['required', 'string', 'max:30'],
        ]);

        $flight = DummyData::flight($id, $data['date']) ?? abort(404);
        $classes = DummyData::seatClasses();
        $qty = count($data['passengers']);
        $code = 'AF'.strtoupper(substr(md5(uniqid('', true)), 0, 6));

        $bookings = session('bookings', []);
        $bookings[$code] = [
            'code' => $code,
            'user_id' => $request->user()->id,
            'flight_id' => $id,
            'date' => $data['date'],
            'class' => $data['class'],
            'passengers' => array_values($data['passengers']),
            'contact_email' => $data['contact_email'],
            'contact_phone' => $data['contact_phone'],
            'total' => (int) round($flight['price'] * $classes[$data['class']]['multiplier'] * $qty),
            'status' => 'Menunggu Pembayaran',
            'method' => null,
            'created_at' => now()->toDateTimeString(),
        ];
        session(['bookings' => $bookings]);

        return redirect()->route('booking.payment', $code);
    }

    public function payment(string $code)
    {
        $booking = $this->find($code);
        if ($booking['status'] === 'Lunas') {
            return redirect()->route('booking.success', $code);
        }

        return view('booking.payment', ['booking' => $this->hydrate($booking)]);
    }

    /**
     * Bayar pesanan dengan saldo pengguna. Saldo dikunci dan dipotong dalam satu transaksi
     * agar tidak bisa terpotong dua kali atau menjadi negatif.
     */
    public function pay(string $code): RedirectResponse
    {
        $booking = $this->find($code);

        if ($booking['status'] !== 'Menunggu Pembayaran') {
            return redirect()->route('booking.index')->with('success', "Pesanan {$code} sudah diproses.");
        }

        $isPaid = DB::transaction(function () use ($booking): bool {
            $user = User::query()->whereKey(auth()->id())->lockForUpdate()->firstOrFail();

            if ($user->balance < $booking['total']) {
                return false;
            }

            $user->decrement('balance', $booking['total']);

            return true;
        });

        if (! $isPaid) {
            return back()->withErrors(['balance' => 'Saldo tidak cukup. Silakan isi saldo di halaman profil.']);
        }

        $bookings = session('bookings');
        $bookings[$code]['status'] = 'Lunas';
        $bookings[$code]['method'] = 'Saldo';
        session(['bookings' => $bookings]);

        return redirect()->route('booking.success', $booking['code']);
    }

    public function success(string $code)
    {
        $booking = $this->find($code);
        abort_unless($booking['status'] === 'Lunas', 404);

        return view('booking.success', ['booking' => $this->hydrate($booking)]);
    }

    /**
     * Batalkan pesanan. Pesanan yang sudah lunas dikembalikan ke saldo pengguna.
     */
    public function cancel(string $code): RedirectResponse
    {
        $booking = $this->find($code);

        if ($booking['status'] === 'Dibatalkan') {
            return redirect()->route('booking.index');
        }

        $isRefunded = $booking['status'] === 'Lunas';

        if ($isRefunded) {
            DB::transaction(function () use ($booking): void {
                User::query()->whereKey(auth()->id())->lockForUpdate()->increment('balance', $booking['total']);
            });
        }

        $bookings = session('bookings');
        $bookings[$code]['status'] = 'Dibatalkan';
        session(['bookings' => $bookings]);

        return redirect()->route('booking.index')->with(
            'success',
            $isRefunded ? "Pesanan {$code} dibatalkan, saldo dikembalikan." : "Pesanan {$code} dibatalkan."
        );
    }

    private function find(string $code): array
    {
        $booking = session("bookings.{$code}") ?? abort(404);
        abort_unless($booking['user_id'] === auth()->id(), 403);

        return $booking;
    }

    private function hydrate(array $booking): array
    {
        $booking['flight'] = DummyData::flight($booking['flight_id'], $booking['date']);
        $booking['class_label'] = DummyData::seatClasses()[$booking['class']]['label'];
        $booking['airports'] = DummyData::airports();

        return $booking;
    }
}
