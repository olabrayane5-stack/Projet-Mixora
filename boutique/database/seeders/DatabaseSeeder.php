<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SettingSeeder::class,
            CategorySeeder::class,
            ZoneSeeder::class,
            PageSeeder::class,
            AdminUserSeeder::class,
            ProductSeeder::class,
        ]);
    }
}
