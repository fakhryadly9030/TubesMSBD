<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\DummyData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileAndBalanceTest extends TestCase
{
    use RefreshDatabase;

    private const FLIGHT_ID = 1;

    /**
     * @return array{code: string, total: int}
     */
    private function createBooking(User $user): array
    {
        $date = now()->addDay()->toDateString();

        $this->actingAs($user)->post(route('booking.store', self::FLIGHT_ID), [
            'date' => $date,
            'class' => 'economy',
            'contact_email' => $user->email,
            'contact_phone' => '08123456789',
            'passengers' => [['name' => 'Budi', 'id_number' => '1234567890']],
        ])->assertRedirect();

        $booking = collect(session('bookings'))->first();

        return ['code' => $booking['code'], 'total' => $booking['total']];
    }

    public function test_new_user_starts_with_zero_balance(): void
    {
        $this->assertSame(0, User::factory()->create()->fresh()->balance);
    }

    public function test_guest_cannot_open_profile(): void
    {
        $this->get(route('profile.show'))->assertRedirect(route('login'));
    }

    public function test_user_can_update_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Nama Baru',
            'email' => 'baru@example.com',
            'phone' => '0812',
        ])->assertRedirect(route('profile.show'));

        $user->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('baru@example.com', $user->email);
        $this->assertSame('0812', $user->phone);
    }

    public function test_profile_update_cannot_change_balance(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'balance' => 999999999,
        ]);

        $this->assertSame(0, $user->fresh()->balance);
    }

    public function test_user_can_change_password_only_with_correct_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'salah',
            'password' => 'passwordbaru1',
            'password_confirmation' => 'passwordbaru1',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'password',
            'password' => 'passwordbaru1',
            'password_confirmation' => 'passwordbaru1',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('passwordbaru1', $user->fresh()->password));
    }

    public function test_user_can_top_up_balance(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('profile.topup'), ['amount' => 250000])
            ->assertRedirect(route('profile.show'));

        $this->assertSame(250000, $user->fresh()->balance);
    }

    public function test_top_up_rejects_invalid_amount(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('profile.topup'), ['amount' => 500])->assertSessionHasErrors('amount');
        $this->actingAs($user)->post(route('profile.topup'), ['amount' => -100000])->assertSessionHasErrors('amount');

        $this->assertSame(0, $user->fresh()->balance);
    }

    public function test_payment_deducts_balance(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['balance' => 10_000_000])->save();
        $booking = $this->createBooking($user);

        $this->post(route('booking.pay', $booking['code']))
            ->assertRedirect(route('booking.success', $booking['code']));

        $this->assertSame(10_000_000 - $booking['total'], $user->fresh()->balance);
        $this->assertSame('Lunas', session("bookings.{$booking['code']}.status"));
    }

    public function test_payment_fails_when_balance_is_insufficient(): void
    {
        $user = User::factory()->create();
        $booking = $this->createBooking($user);

        $this->post(route('booking.pay', $booking['code']))->assertSessionHasErrors('balance');

        $this->assertSame(0, $user->fresh()->balance);
        $this->assertSame('Menunggu Pembayaran', session("bookings.{$booking['code']}.status"));
    }

    public function test_paying_twice_only_charges_once(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['balance' => 10_000_000])->save();
        $booking = $this->createBooking($user);

        $this->post(route('booking.pay', $booking['code']));
        $this->post(route('booking.pay', $booking['code']));

        $this->assertSame(10_000_000 - $booking['total'], $user->fresh()->balance);
    }

    public function test_cancelling_paid_booking_refunds_balance_once(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['balance' => 10_000_000])->save();
        $booking = $this->createBooking($user);

        $this->post(route('booking.pay', $booking['code']));
        $this->post(route('booking.cancel', $booking['code']));
        $this->post(route('booking.cancel', $booking['code']));

        $this->assertSame(10_000_000, $user->fresh()->balance);
    }

    public function test_cancelling_unpaid_booking_does_not_change_balance(): void
    {
        $user = User::factory()->create();
        $booking = $this->createBooking($user);

        $this->post(route('booking.cancel', $booking['code']));

        $this->assertSame(0, $user->fresh()->balance);
    }

    public function test_flight_data_for_tests_exists(): void
    {
        $this->assertNotNull(DummyData::flight(self::FLIGHT_ID, now()->addDay()->toDateString()));
    }
}
