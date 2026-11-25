<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Flight;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\BuildsFlightData;
use Tests\Concerns\RefreshDatabases;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use BuildsFlightData, RefreshDatabases;

    /** @param  list<string>  $names */
    private function book(User $user, Flight $flight, array $names = ['Budi'], string $class = 'economy'): TestResponse
    {
        return $this->actingAs($user)->post(route('booking.store', $flight->id), [
            'class' => $class,
            'contact_email' => $user->email,
            'contact_phone' => '08123456789',
            'passengers' => array_map(fn (string $name, int $i): array => ['name' => $name, 'id_number' => '320100000000000'.$i], $names, array_keys($names)),
        ]);
    }

    public function test_booking_holds_seats_and_locks_price_in_database(): void
    {
        $user = User::factory()->create();
        $flight = $this->flight();
        $expectedPrice = (int) DB::scalar("SELECT fn_harga_tiket(?, 'premium')", [$flight->id]);

        $response = $this->book($user, $flight, ['Budi', 'Siti'], 'premium');

        $booking = Booking::query()->sole();
        $response->assertRedirect(route('booking.payment', $booking->booking_code));
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{6}$/', $booking->booking_code);
        $this->assertSame('pending', $booking->status);
        $this->assertSame($expectedPrice, $booking->price_per_pax);
        $this->assertSame($expectedPrice * 2, $booking->total_amount);
        $this->assertTrue($booking->expires_at->between(now()->addMinutes(14), now()->addMinutes(16)));
        $this->assertSame(98, $flight->fresh()->seats_available);
        $this->assertSame(2, $booking->passengers()->count());
        $this->assertDatabaseHas('booking_status_histories', ['booking_id' => $booking->id, 'old_status' => null, 'new_status' => 'pending']);
    }

    public function test_payment_deducts_balance_and_issues_e_tickets(): void
    {
        $user = User::factory()->create();
        $this->fundUser($user, 5_000_000);
        $this->book($user, $this->flight(), ['Budi', 'Siti']);
        $booking = Booking::query()->sole();

        $this->post(route('booking.pay', $booking->booking_code))->assertRedirect(route('booking.success', $booking->booking_code));

        $booking->refresh();
        $this->assertSame('paid', $booking->status);
        $this->assertSame(5_000_000 - $booking->total_amount, $user->fresh()->balance);
        $this->assertSame(2, $booking->passengers()->whereNotNull('ticket_number')->count());
        $this->assertDatabaseHas('wallet_transactions', ['booking_id' => $booking->id, 'type' => 'payment', 'amount' => $booking->total_amount]);

        $this->get(route('booking.success', $booking->booking_code))->assertOk()->assertSee($booking->passengers->first()->ticket_number);
    }

    public function test_payment_fails_when_balance_is_insufficient(): void
    {
        $user = User::factory()->create();
        $this->book($user, $this->flight());
        $booking = Booking::query()->sole();

        $this->post(route('booking.pay', $booking->booking_code))
            ->assertSessionHasErrors(['balance' => 'Saldo tidak cukup. Saldo kamu Rp0, dibutuhkan Rp'.number_format($booking->total_amount, 0, ',', '.').'.']);

        $this->assertSame(0, $user->fresh()->balance);
        $this->assertSame('pending', $booking->fresh()->status);
        $this->assertSame(0, DB::table('wallet_transactions')->count());
    }

    public function test_paying_twice_only_charges_once(): void
    {
        $user = User::factory()->create();
        $this->fundUser($user, 5_000_000);
        $this->book($user, $this->flight());
        $booking = Booking::query()->sole();

        $this->post(route('booking.pay', $booking->booking_code));
        $this->post(route('booking.pay', $booking->booking_code));

        $this->assertSame(5_000_000 - $booking->total_amount, $user->fresh()->balance);
        $this->assertSame(1, DB::table('wallet_transactions')->where('type', 'payment')->count());
    }

    public function test_cancelling_paid_booking_more_than_24_hours_before_refunds_fully(): void
    {
        $user = User::factory()->create();
        $this->fundUser($user, 5_000_000);
        $flight = $this->flight();
        $this->book($user, $flight);
        $booking = Booking::query()->sole();
        $this->post(route('booking.pay', $booking->booking_code));

        $this->post(route('booking.cancel', $booking->booking_code))->assertRedirect(route('booking.index'));
        $this->post(route('booking.cancel', $booking->booking_code));

        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame(5_000_000, $user->fresh()->balance);
        $this->assertSame(100, $flight->fresh()->seats_available);
    }

    public function test_cancelling_paid_booking_within_24_hours_refunds_75_percent(): void
    {
        $user = User::factory()->create();
        $this->fundUser($user, 5_000_000);
        $this->book($user, $this->flight(departure: now()->addHours(10)));
        $booking = Booking::query()->sole();
        $this->post(route('booking.pay', $booking->booking_code));

        $this->post(route('booking.cancel', $booking->booking_code));

        $refund = (int) (round($booking->total_amount * 0.75 / 1000) * 1000);
        $this->assertSame(5_000_000 - $booking->total_amount + $refund, $user->fresh()->balance);
    }

    public function test_paid_booking_cannot_be_cancelled_within_3_hours(): void
    {
        $user = User::factory()->create();
        $this->fundUser($user, 5_000_000);
        $this->book($user, $this->flight(departure: now()->addHours(2)));
        $booking = Booking::query()->sole();
        $this->post(route('booking.pay', $booking->booking_code));

        $this->post(route('booking.cancel', $booking->booking_code))->assertSessionHasErrors('booking');

        $this->assertSame('paid', $booking->fresh()->status);
    }

    public function test_cancelling_unpaid_booking_releases_seats_without_touching_balance(): void
    {
        $user = User::factory()->create();
        $flight = $this->flight();
        $this->book($user, $flight, ['A', 'B', 'C']);
        $booking = Booking::query()->sole();

        $this->post(route('booking.cancel', $booking->booking_code));

        $this->assertSame(0, $user->fresh()->balance);
        $this->assertSame(100, $flight->fresh()->seats_available);
    }

    public function test_unpaid_booking_expires_and_releases_seats(): void
    {
        $user = User::factory()->create();
        $flight = $this->flight();
        $this->book($user, $flight, ['A', 'B']);
        $booking = Booking::query()->sole();
        DB::table('bookings')->where('id', $booking->id)->update(['expires_at' => now()->subMinute()]);

        $this->artisan('aerofind:expire-pending')->assertSuccessful();

        $this->assertSame('expired', $booking->fresh()->status);
        $this->assertSame(100, $flight->fresh()->seats_available);
        $this->post(route('booking.pay', $booking->booking_code))->assertSessionHasErrors('balance');
    }

    public function test_cannot_book_more_seats_than_available(): void
    {
        $flight = $this->flight(['seats_available' => 1]);

        $this->book(User::factory()->create(), $flight, ['A', 'B'])->assertSessionHasErrors(['booking' => 'Kursi tidak cukup. Sisa 1 kursi.']);

        $this->assertSame(0, Booking::query()->count());
        $this->assertSame(1, $flight->fresh()->seats_available);
    }

    public function test_cannot_book_flight_departing_within_an_hour(): void
    {
        $flight = $this->flight(departure: now()->addMinutes(30));

        $this->book(User::factory()->create(), $flight)->assertSessionHasErrors('booking');
        $this->assertSame(0, Booking::query()->count());
    }

    public function test_user_cannot_access_another_users_booking(): void
    {
        $this->book(User::factory()->create(), $this->flight());
        $booking = Booking::query()->sole();

        $this->actingAs(User::factory()->create())->get(route('booking.payment', $booking->booking_code))->assertNotFound();
        $this->post(route('booking.pay', $booking->booking_code))->assertNotFound();
    }

    public function test_booking_pages_render(): void
    {
        $user = User::factory()->create();
        $flight = $this->flight();

        $this->actingAs($user)->get(route('flights.show', $flight->id))->assertOk()->assertSee('Premium Ekonomi');
        $this->get(route('booking.create', ['id' => $flight->id, 'class' => 'business', 'qty' => 2]))->assertOk()->assertSee('Penumpang 2');
        $this->book($user, $flight);
        $booking = Booking::query()->sole();
        $this->get(route('booking.payment', $booking->booking_code))->assertOk()->assertSee('Saldo kurang');
        $this->get(route('booking.index'))->assertOk()->assertSee($booking->booking_code);
    }
}
