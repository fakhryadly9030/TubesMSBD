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

    public function test_public_pages_render_with_real_data(): void
    {
        $this->seed(AirlineSeeder::class);
        $flight = $this->flight();

        $this->get(route('airlines.index'))->assertOk()->assertSee('Garuda')->assertSee('Singapore Airlines');
        $this->get(route('airlines.index', ['negara' => 'SG']))->assertOk()->assertSee('Scoot')->assertDontSee('Lion Airlines');
        $this->get(route('airlines.show', 'ga'))->assertOk()->assertSee('GA410');
        $this->flight(['flight_iata' => 'GA402', 'flight_number' => '402'], now()->addHours(3));
        $this->get(route('airports.airlines', 'CGK'))->assertOk()->assertSee('GA402')->assertSee('Keberangkatan');
        $this->get(route('airports.airlines', 'DPS'))->assertOk()->assertSee('GA402');
        $this->get(route('flights.index', ['date' => $flight->flight_date->toDateString()]))->assertOk()->assertSee('GA410');
        $this->get(route('flights.show', $flight->id))->assertOk();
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
