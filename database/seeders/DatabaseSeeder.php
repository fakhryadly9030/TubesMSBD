<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {

        User::firstOrCreate([
            'email' => 'test@example.com',
        ], [
            'name' => 'Test User',
            'password' => bcrypt('password')
        ]);

        User::firstOrCreate([
            'email' => 'admin@aerofind.test',
        ], [
            'name' => 'Admin AeroFind',
            'password' => bcrypt('admin12345'),
            'role' => 'admin',
        ]);

        // Panggil RegionSeeder agar CSV wilayah ikut di-seed ke database
        $this->call([
            RegionSeeder::class,
            AirportSeeder::class,
            AirlineSeeder::class,
        ]);
    }
}
