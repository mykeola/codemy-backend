<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
// use Database\Seeders\DevSeeder;
// use Database\Seeders\MarketplaceSeeder;
// use Database\Seeders\PlantProfileSeeder;
use Database\Seeders\SuperAdminSeeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // $this->call([
        //     DevSeeder::class,
        // ]);
        // $this->call([
        //     MarketplaceSeeder::class,
        // ]);
        // $this->call([
        //     PlantProfileSeeder::class,
        // ]);
        $this->call([
            SuperAdminSeeder::class,
        ]);
    }
}
