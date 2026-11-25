<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Log\ActivityLog;
use App\Models\User;
use App\Models\Views\SalesReport;
use App\Models\Views\WalletSummary;
use App\Services\BookingService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\BuildsFlightData;
use Tests\Concerns\RefreshDatabases;
use Tests\TestCase;

/** Menguji langsung function, trigger, procedure, view, dan pemisahan dua database. */
class DatabaseComponentsTest extends TestCase
{
    use BuildsFlightData, RefreshDatabases;

    public function test_distance_function_returns_great_circle_distance(): void
    {
        $km = (float) DB::scalar('SELECT fn_jarak_km(-6.1255, 106.6559, -8.7482, 115.1672)');

        $this->assertEqualsWithDelta(982, $km, 15);
    }

    public function test_ticket_price_rises_when_seats_fill_up(): void
    {
        $empty = $this->flight();
        $full = $this->flight(['flight_iata' => 'GA412', 'flight_number' => '412', 'seats_available' => 10]);

        $emptyPrice = (int) DB::scalar("SELECT fn_harga_tiket(?, 'economy')", [$empty->id]);
        $fullPrice = (int) DB::scalar("SELECT fn_harga_tiket(?, 'economy')", [$full->id]);
        $businessPrice = (int) DB::scalar("SELECT fn_harga_tiket(?, 'business')", [$empty->id]);

        $this->assertSame(1_000_000, $emptyPrice);
        $this->assertSame(1_270_000, $fullPrice);
        $this->assertSame(2_200_000, $businessPrice);
    }

    public function test_balance_cannot_be_changed_without_ledger(): void
    {
        $user = User::factory()->create();

        try {
            DB::table('users')->where('id', $user->id)->update(['balance' => 999999]);
            $this->fail('Saldo seharusnya ditolak trigger.');
        } catch (QueryException $exception) {
            $this->assertSame('AF031', $exception->errorInfo[0]);
        }
    }

    public function test_ledger_rows_cannot_be_edited_or_deleted(): void
    {
        $user = User::factory()->create();
        $this->fundUser($user, 100000);

        $this->expectException(QueryException::class);
        DB::table('wallet_transactions')->delete();
    }

    public function test_invalid_booking_status_transition_is_rejected(): void
    {
        $user = User::factory()->create();
        $booking = app(BookingService::class)->create($user, $this->flight()->id, 'economy', [['name' => 'A', 'id_number' => '1']], 'a@b.c', '0812');
        DB::table('bookings')->where('id', $booking->id)->update(['status' => 'cancelled']);

        try {
            DB::table('bookings')->where('id', $booking->id)->update(['status' => 'paid']);
            $this->fail('Transisi cancelled -> paid seharusnya ditolak.');
        } catch (QueryException $exception) {
            $this->assertSame('AF020', $exception->errorInfo[0]);
        }
    }

    public function test_views_summarise_wallet_and_sales(): void
    {
        $user = User::factory()->create();
        $this->fundUser($user, 3_000_000);
        $booking = app(BookingService::class)->create($user, $this->flight()->id, 'economy', [['name' => 'A', 'id_number' => '1']], 'a@b.c', '0812');
        app(BookingService::class)->pay($user, $booking);

        $wallet = WalletSummary::query()->findOrFail($user->id);
        $this->assertSame(3_000_000, $wallet->total_isi);
        $this->assertSame($booking->fresh()->total_amount, $wallet->total_bayar);
        $this->assertTrue($wallet->saldo_cocok);

        $sales = SalesReport::query()->where('airline_iata', 'GA')->sole();
        $this->assertSame(1, $sales->jumlah_pesanan);
        $this->assertSame($booking->fresh()->total_amount, $sales->pendapatan);
    }

    public function test_logs_live_in_the_second_database(): void
    {
        $user = User::factory()->create();
        $this->fundUser($user, 100000);

        $this->assertSame('pgsql_log', (new ActivityLog)->getConnectionName());
        $this->assertTrue(Schema::connection('pgsql_log')->hasTable('activity_logs'));
        $this->assertFalse(Schema::connection('pgsql')->hasTable('activity_logs'));
        $this->assertFalse(Schema::connection('pgsql_log')->hasTable('bookings'));
        $this->assertSame(1, ActivityLog::query()->where('action', 'topup.paid')->count());
        $this->assertSame(0, Booking::query()->count());
    }
}
