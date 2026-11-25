<?php

namespace Tests\Feature;

use App\Exceptions\AirLabsException;
use App\Models\Flight;
use App\Models\Log\ApiRequestLog;
use App\Models\Log\FlightStatusLog;
use App\Models\User;
use App\Services\FlightSyncService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsFlightData;
use Tests\Concerns\RefreshDatabases;
use Tests\TestCase;

class AirLabsSyncTest extends TestCase
{
    use BuildsFlightData, RefreshDatabases;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.airlabs.key' => 'test-key',
            'services.airlabs.projection_days' => 3,
            'services.airlabs.monthly_limit' => 100,
        ]);

        $this->airport('CGK', 'WIII', 'Jakarta', -6.1255, 106.6559);
        $this->airport('DPS', 'WADD', 'Denpasar', -8.7482, 115.1672, 'Asia/Makassar');
        $this->airport('SIN', 'WSSS', 'Singapore', 1.3502, 103.9940, 'Asia/Singapore');
        $this->airline('GA', 'Garuda');
        $this->airline('QG', 'Citilink Indonesia');
        $this->airline('SQ', 'Singapore Airlines');
    }

    /** @return list<array<string, mixed>> */
    private function rows(string $status = 'scheduled', int $delay = 0): array
    {
        $departure = now()->addHours(5)->startOfMinute()->utc();
        $local = fn ($time, string $tz) => $time->copy()->setTimezone($tz)->format('Y-m-d H:i');

        return [
            // Data lengkap (paket berbayar): ada waktu UTC, status, gate.
            [
                'airline_iata' => 'GA', 'flight_iata' => 'GA410', 'flight_number' => '410',
                'dep_iata' => 'CGK', 'dep_time' => $local($departure, 'Asia/Jakarta'), 'dep_time_utc' => $departure->format('Y-m-d H:i'),
                'arr_iata' => 'DPS', 'arr_time' => $local($departure->copy()->addMinutes(110), 'Asia/Makassar'), 'arr_time_utc' => $departure->copy()->addMinutes(110)->format('Y-m-d H:i'),
                'dep_terminal' => '3', 'dep_gate' => 'D5', 'aircraft_icao' => 'B738', 'status' => $status, 'dep_delayed' => $delay,
            ],
            // Data paket gratis: hanya jam lokal.
            [
                'airline_iata' => 'QG', 'flight_iata' => 'QG690', 'flight_number' => '690',
                'dep_iata' => 'CGK', 'dep_time' => $local($departure->copy()->addHour(), 'Asia/Jakarta'),
                'arr_iata' => 'SIN', 'arr_time' => $local($departure->copy()->addHour()->addMinutes(100), 'Asia/Singapore'),
            ],
            // Codeshare -> dilewati.
            [
                'airline_iata' => 'SQ', 'flight_iata' => 'SQ5010', 'flight_number' => '5010', 'cs_flight_iata' => 'GA410',
                'dep_iata' => 'CGK', 'dep_time' => $local($departure, 'Asia/Jakarta'),
                'arr_iata' => 'DPS', 'arr_time' => $local($departure->copy()->addMinutes(110), 'Asia/Makassar'),
            ],
            // Tujuan di luar data bandara ASEAN -> dilewati.
            [
                'airline_iata' => 'GA', 'flight_iata' => 'GA874', 'flight_number' => '874',
                'dep_iata' => 'CGK', 'dep_time' => $local($departure, 'Asia/Jakarta'),
                'arr_iata' => 'NRT', 'arr_time' => $local($departure->copy()->addHours(7), 'Asia/Tokyo'),
            ],
        ];
    }

    public function test_sync_saves_asean_flights_projects_daily_schedule_and_logs_request(): void
    {
        Http::fake(['airlabs.co/*' => Http::response(['request' => ['key' => ['api_key' => 'x']], 'response' => $this->rows()])]);

        $result = app(FlightSyncService::class)->syncAirport('cgk');

        $this->assertSame(['airport' => 'CGK', 'fetched' => 4, 'saved' => 2, 'projected' => 6, 'skipped' => 2, 'status_changes' => 0], $result);

        $garuda = Flight::query()->where('flight_iata', 'GA410')->where('source', 'airlabs')->sole();
        $this->assertSame(110, $garuda->fresh()->duration_minutes);
        $this->assertSame('D5', $garuda->dep_gate);
        $this->assertSame(189, $garuda->seats_total);
        $this->assertGreaterThan(0, $garuda->base_price);

        $citilink = Flight::query()->where('flight_iata', 'QG690')->where('source', 'airlabs')->sole();
        $this->assertSame(100, $citilink->fresh()->duration_minutes, 'Jam lokal beda zona waktu harus dikonversi ke UTC.');
        $this->assertSame(3, Flight::query()->where('flight_iata', 'QG690')->where('source', 'proyeksi')->count());

        Http::assertSent(fn (Request $request) => $request['dep_iata'] === 'CGK'
            && $request['api_key'] === 'test-key'
            && str_contains($request['airline_iata'], 'GA'));

        $log = ApiRequestLog::query()->sole();
        $this->assertTrue($log->success);
        $this->assertSame(4, $log->result_count);
        $this->assertArrayNotHasKey('api_key', $log->params);
        $this->assertStringNotContainsString('test-key', json_encode($log->response_body));
    }

    public function test_status_changes_are_recorded_in_log_database(): void
    {
        Http::fakeSequence('airlabs.co/*')
            ->push(['response' => $this->rows()])
            ->push(['response' => $this->rows('active', 25)]);

        $service = app(FlightSyncService::class);
        $service->syncAirport('CGK');
        $result = $service->syncAirport('CGK');

        $this->assertSame(1, $result['status_changes']);
        $flight = Flight::query()->where('flight_iata', 'GA410')->where('source', 'airlabs')->sole();
        $this->assertSame('active', $flight->status);
        $this->assertSame(25, $flight->delay_minutes);
        $this->assertDatabaseHas('flight_status_logs', [
            'flight_id' => $flight->id, 'old_status' => 'scheduled', 'new_status' => 'active', 'new_delay_minutes' => 25,
        ], 'pgsql_log');
        $this->assertSame(1, FlightStatusLog::query()->count());
    }

    public function test_sync_stops_when_monthly_quota_is_used_up(): void
    {
        config(['services.airlabs.monthly_limit' => 1]);
        ApiRequestLog::query()->create(['endpoint' => 'schedules', 'success' => true, 'requested_at' => now()]);
        Http::fake();

        $this->expectException(AirLabsException::class);

        try {
            app(FlightSyncService::class)->syncAirport('CGK');
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_api_error_is_logged_and_reported(): void
    {
        Http::fake(['airlabs.co/*' => Http::response(['error' => ['message' => 'Unknown api_key', 'code' => 'unknown_api_key']], 200)]);

        try {
            app(FlightSyncService::class)->syncAirport('CGK');
            $this->fail('Seharusnya gagal.');
        } catch (AirLabsException $exception) {
            $this->assertStringContainsString('Unknown api_key', $exception->getMessage());
        }

        $this->assertFalse(ApiRequestLog::query()->sole()->success);
    }

    public function test_page_refresh_calls_airlabs_at_most_once_per_window(): void
    {
        Http::fake(['airlabs.co/*' => Http::response(['response' => $this->rows()])]);

        $date = now()->addHours(5)->setTimezone('Asia/Jakarta')->toDateString();
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('flights.index', ['from' => 'CGK', 'date' => $date]))->assertOk();
        $this->actingAs($user)->get(route('flights.index', ['from' => 'CGK', 'date' => $date]))->assertOk()->assertSee('GA410');

        Http::assertSentCount(1);
    }

    public function test_manual_sync_counts_as_fresh_for_web_pages(): void
    {
        Http::fake(['airlabs.co/*' => Http::response(['response' => $this->rows()])]);

        $this->artisan('airlabs:sync', ['airports' => ['CGK']])->assertSuccessful();
        $this->actingAs(User::factory()->create())->get(route('flights.index', ['from' => 'CGK']))->assertOk();

        Http::assertSentCount(1);
    }

    public function test_status_endpoint_returns_live_payload(): void
    {
        Http::fake(['airlabs.co/*' => Http::response(['response' => $this->rows('active', 15)])]);
        app(FlightSyncService::class)->syncAirport('CGK');
        $flight = Flight::query()->where('flight_iata', 'GA410')->where('source', 'airlabs')->sole();

        $this->actingAs(User::factory()->create())
            ->getJson(route('flights.status', ['ids' => $flight->id]))
            ->assertOk()
            ->assertJsonPath('data.0.id', $flight->id)
            ->assertJsonPath('data.0.status', 'active')
            ->assertJsonPath('data.0.gate', 'D5');
    }

    public function test_sync_command_prints_summary(): void
    {
        Http::fake(['airlabs.co/*' => Http::response(['response' => $this->rows()])]);

        $this->artisan('airlabs:sync', ['airports' => ['CGK']])->assertSuccessful();

        $this->assertSame(2, Flight::query()->where('source', 'airlabs')->count());
    }
}
