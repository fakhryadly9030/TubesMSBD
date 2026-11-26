<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use App\Services\BookingService;
use App\Support\DatabaseContext;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFlightData;
use Tests\Concerns\RefreshDatabases;
use Tests\TestCase;

/**
 * Row-Level Security diuji dengan peran biasa (bukan superuser), karena superuser selalu
 * melewati RLS. Peran dan hak dibuat di dalam transaksi test, lalu ikut di-rollback.
 */
class RowLevelSecurityTest extends TestCase
{
    use BuildsFlightData, RefreshDatabases;

    public function test_each_user_only_sees_and_writes_their_own_rows(): void
    {
        $flight = $this->flight();
        [$a, $b] = User::factory()->count(2)->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->fundUser($a, 2_000_000);
        $this->fundUser($b, 2_000_000);

        $service = app(BookingService::class);
        $mine = $service->create($a, $flight->id, 'economy', [['name' => 'Ani', 'id_number' => '3201234567890001']], 'a@x.test', '0812');
        $service->create($b, $flight->id, 'economy', [['name' => 'Budi', 'id_number' => '3201234567890002']], 'b@x.test', '0812');

        DB::statement("DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'aerofind_uji_rls') THEN CREATE ROLE aerofind_uji_rls NOLOGIN; END IF; END $$");
        DB::statement('GRANT SELECT, INSERT, UPDATE ON ALL TABLES IN SCHEMA public TO aerofind_uji_rls');
        DB::statement('GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO aerofind_uji_rls');
        DB::statement('SET LOCAL ROLE aerofind_uji_rls');

        DatabaseContext::apply($a->id, DatabaseContext::USER);
        $this->assertSame([$mine->id], Booking::query()->pluck('id')->all());
        $this->assertSame(1, DB::table('booking_passengers')->count());
        $this->assertSame(1, DB::table('wallet_topups')->count());

        DatabaseContext::apply($b->id, DatabaseContext::USER);
        $this->assertFalse(Booking::query()->where('booking_code', $mine->booking_code)->exists());

        try {
            DB::transaction(fn () => DB::table('wallet_transactions')->insert([
                'user_id' => $a->id, 'type' => 'refund', 'amount' => 1000, 'description' => 'atas nama orang lain',
            ]));
            $this->fail('Penumpang B tidak boleh menulis mutasi saldo atas nama A.');
        } catch (QueryException $exception) {
            $this->assertSame('42501', $exception->errorInfo[0]);
            $this->assertStringContainsString('row-level security', $exception->getMessage());
        }

        DatabaseContext::apply(null, DatabaseContext::ANONYMOUS);
        $this->assertSame(0, Booking::query()->count());

        DatabaseContext::apply($admin->id, DatabaseContext::ADMIN);
        $this->assertSame(2, Booking::query()->count());
        $this->assertSame(2, DB::table('booking_passengers')->count());
    }

    public function test_report_view_masks_passenger_identity(): void
    {
        $user = User::factory()->create();
        $this->fundUser($user, 2_000_000);
        app(BookingService::class)->create($user, $this->flight()->id, 'economy', [['name' => 'Siti Aminah', 'id_number' => '3201234567890001']], 'a@x.test', '0812');

        $row = DB::table('v_penumpang_samar')->first();

        $this->assertSame('S**********', $row->nama_samar);
        $this->assertSame('xxxxxxxxxxxx0001', $row->identitas_samar);
    }
}