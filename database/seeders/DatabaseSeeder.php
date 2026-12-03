<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
            CitySeeder::class,
            CategorySeeder::class,
            VisaTypeSeeder::class,
            ProfileSeeder::class,
        ]);
    }
}
