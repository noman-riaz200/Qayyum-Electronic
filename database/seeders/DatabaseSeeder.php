<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the shopkeeper, shop settings, and sample khata data.
     */
    public function run(): void
    {
        $this->call([
            ShopkeeperSeeder::class,
            SettingsSeeder::class,
            ShopSampleSeeder::class,
        ]);
    }
}
