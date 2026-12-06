<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents, RefusesProduction;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->refuseInProduction();

        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $this->call(PetHotelSeeder::class);
        $this->call(HotelAvailabilitySeeder::class);
        $this->call(AdminUserSeeder::class);
        $this->call(HotelOwnerSeeder::class);
        // Last: its hotels must not get the Sunday closures above.
        $this->call(PersonaSeeder::class);
    }
}
