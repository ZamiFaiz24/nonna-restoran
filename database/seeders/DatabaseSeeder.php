<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            SettingSeeder::class,
            CategorySeeder::class,
            TableSeeder::class,
            MenuSeeder::class,
            BookingSeeder::class,
            OrderSeeder::class,
            BillSeeder::class,
        ]);
    }
}
