<?php

namespace Database\Seeders;

use App\Models\RestaurantTable;
use Illuminate\Database\Seeder;

class TableSeeder extends Seeder
{
    public function run(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            RestaurantTable::create([
                'number' => str_pad($i, 2, '0', STR_PAD_LEFT),
                'name' => 'Meja ' . str_pad($i, 2, '0', STR_PAD_LEFT),
                'capacity' => 4,
                'qr_token' => \Illuminate\Support\Str::uuid(),
                'status' => 'available',
            ]);
        }
    }
}
