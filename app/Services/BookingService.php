<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Alur pembelian tiket. Aturan penting dijalankan di database:
 * - trigger trg_bookings_before_insert : cek kursi & jadwal, kunci harga (fn_harga_tiket), kode booking.
 * - trigger trg_bookings_seats         : kursi ditahan selama menunggu pembayaran.
 * - procedure sp_bayar_booking         : potong saldo + terbitkan nomor e-tiket dalam satu transaksi.
 * - procedure sp_batal_booking         : batal + refund sesuai fn_nilai_refund.
 */
class BookingService
{
    public const MAX_PASSENGERS = 5;

    public function __construct(
        private TransactionExpiry $expiry,
        private ActivityLogger $activity,
    ) {}

    /**
     * @param  list<array{name: string, id_number: string}>  $passengers
     */
    public function create(User $user, int $flightId, string $seatClass, array $passengers, string $email, string $phone): Booking
    {
        $booking = BusinessRuleException::guard(fn () => DB::transaction(function () use ($user, $flightId, $seatClass, $passengers, $email, $phone): Booking {
            $booking = Booking::query()->create([
                'user_id' => $user->id,
                'flight_id' => $flightId,
                'seat_class' => $seatClass,
                'passenger_count' => count($passengers),
                'contact_email' => $email,
                'contact_phone' => $phone,
            ]);

            $booking->passengers()->createMany(array_map(fn (array $passenger): array => [
                'full_name' => $passenger['name'],
                'id_number' => $passenger['id_number'],
            ], $passengers));

            return $booking->refresh();
        }));

        $this->activity->log('booking.created', $booking, [
            'flight_id' => $flightId,
            'passengers' => count($passengers),
            'total' => $booking->total_amount,
        ], $user);

        return $booking;
    }

    public function pay(User $user, Booking $booking): Booking
    {
        $this->expiry->run();

        BusinessRuleException::guard(fn () => DB::transaction(
            fn () => DB::statement('CALL sp_bayar_booking(?, ?)', [$booking->id, $user->id])
        ));

        $this->activity->log('booking.paid', $booking, ['total' => $booking->total_amount], $user);

        return $booking->refresh();
    }

    /** @return int nilai refund yang dikembalikan ke saldo */
    public function cancel(User $user, Booking $booking): int
    {
        $refund = $booking->isPaid() ? $booking->refundEstimate() : 0;

        BusinessRuleException::guard(fn () => DB::transaction(
            fn () => DB::statement('CALL sp_batal_booking(?, ?)', [$booking->id, $user->id])
        ));

        $refunded = (int) $booking->walletTransactions()->where('type', 'refund')->value('amount');

        $this->activity->log('booking.cancelled', $booking, ['refund' => $refunded ?: $refund], $user);

        return $refunded;
    }
}
