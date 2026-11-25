<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AirlineSeeder;
use Tests\Concerns\BuildsFlightData;
use Tests\Concerns\RefreshDatabases;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use BuildsFlightData, RefreshDatabases;

    public function test_airline_seeder_loads_json_airlines(): void
    {
        $this->seed(AirlineSeeder::class);

        $this->assertDatabaseCount('airlines', 68);
        $this->assertDatabaseHas('airlines', ['iata_code' => 'GA', 'icao_code' => 'GIA', 'country_code' => 'ID']);
        $this->assertDatabaseHas('airlines', ['iata_code' => '5J', 'name' => 'Cebu Pacific']);
        $this->assertDatabaseHas('airlines', ['iata_code' => 'SR', 'icao_code' => null]);
    }

    public function test_guests_cannot_open_airlines_and_flights_pages(): void
    {
        $this->seed(AirlineSeeder::class);
        $flight = $this->flight();

        $this->get(route('airlines.index'))->assertRedirect(route('login'));
        $this->get(route('airlines.show', 'ga'))->assertRedirect(route('login'));
        $this->get(route('airports.airlines', 'CGK'))->assertRedirect(route('login'));
        $this->get(route('flights.index'))->assertRedirect(route('login'));
        $this->get(route('flights.show', $flight->id))->assertRedirect(route('login'));
        $this->getJson(route('flights.status', ['ids' => $flight->id]))->assertUnauthorized();
    }

    public function test_authenticated_airline_and_flight_pages_render_with_real_data(): void
    {
        $this->seed(AirlineSeeder::class);
        $flight = $this->flight();
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('airlines.index'))->assertOk()->assertSee('Garuda')->assertSee('Singapore Airlines');
        $this->actingAs($user)->get(route('airlines.index', ['negara' => 'SG']))->assertOk()->assertSee('Scoot')->assertDontSee('Lion Airlines');
        $this->actingAs($user)->get(route('airlines.show', 'ga'))->assertOk()->assertSee('GA410');
        $this->flight(['flight_iata' => 'GA402', 'flight_number' => '402'], now()->addHours(3));
        $this->actingAs($user)->get(route('airports.airlines', 'CGK'))->assertOk()->assertSee('GA402')->assertSee('Keberangkatan');
        $this->actingAs($user)->get(route('airports.airlines', 'DPS'))->assertOk()->assertSee('GA402');
        $this->actingAs($user)->get(route('flights.index', ['date' => $flight->flight_date->toDateString()]))->assertOk()->assertSee('GA410');
        $this->actingAs($user)->get(route('flights.show', $flight->id))->assertOk();
    }

    public function test_authenticated_and_admin_pages_support_english_locale(): void
    {
        $this->seed(AirlineSeeder::class);
        $flight = $this->flight();
        $user = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)->withSession(['locale' => 'en']);

        $this->get(route('airlines.index'))->assertOk()->assertSee('Airlines')->assertSee('stored schedules');
        $this->get(route('airports.airlines', 'CGK'))->assertOk()->assertSee('Departures')->assertSee('Arrivals');
        $this->get(route('flights.index', ['date' => $flight->flight_date->toDateString()]))->assertOk()->assertSee('Flight Schedules')->assertSee('Scheduled');
        $this->get(route('flights.show', $flight->id))->assertOk()->assertSee('Select Class & Passengers')->assertSee('Premium Economy');
        $this->get(route('wallet.index'))->assertOk()->assertSee('AeroFind Wallet')->assertSee('Balance ledger');
        $this->get(route('profile.show'))->assertOk()->assertSee('My Profile')->assertSee('Personal details');
        $this->get(route('booking.index'))->assertOk()->assertSee('My Bookings')->assertSee('No bookings yet.');

        $this->actingAs($admin)->withSession(['locale' => 'en']);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Upcoming flights')->assertSee('Back to main site');
        $this->get(route('admin.airlines'))->assertOk()->assertSee('Price factor');
        $this->get(route('admin.flights'))->assertOk()->assertSee('Flight Schedules');
        $this->get(route('admin.transactions'))->assertOk()->assertSee('Ticket bookings');
        $this->get(route('admin.users'))->assertOk()->assertSee('Reconciliation');
    }

    public function test_admin_pages_render(): void
    {
        $this->seed(AirlineSeeder::class);
        $this->flight();
        $admin = User::factory()->create(['role' => 'admin']);

        foreach (['admin.dashboard', 'admin.airlines', 'admin.flights', 'admin.transactions', 'admin.users'] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }

        $this->post(route('admin.airlines.toggle', 'GA'))->assertRedirect();
        $this->assertDatabaseHas('airlines', ['iata_code' => 'GA', 'is_active' => false]);
    }

    public function test_regular_user_cannot_open_admin(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
    }
}
