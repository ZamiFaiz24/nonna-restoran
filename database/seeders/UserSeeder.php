<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Admin Restoran',
            'email' => 'admin@restoran.test',
        ]);

        User::factory()->kasir()->create([
            'name' => 'Kasir Utama',
            'email' => 'kasir@restoran.test',
        ]);

        User::factory()->kitchen()->create([
            'name' => 'Kitchen Dapur',
            'email' => 'kitchen@restoran.test',
        ]);

        User::factory(5)->kasir()->create();
    }
}
