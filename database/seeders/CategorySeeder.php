<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Antipasti',
                'slug' => 'antipasti',
                'description' => 'Untuk dibagi',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'name' => 'Pasta',
                'slug' => 'pasta',
                'description' => 'Buatan rumah',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'Pizza',
                'slug' => 'pizza',
                'description' => 'Dari oven',
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'name' => 'Secondi',
                'slug' => 'secondi',
                'description' => 'Piring utama',
                'sort_order' => 4,
                'is_active' => true,
            ],
            [
                'name' => 'Dolci',
                'slug' => 'dolci',
                'description' => 'Penutup',
                'sort_order' => 5,
                'is_active' => true,
            ],
        ];

        foreach ($categories as $data) {
            Category::create($data);
        }
    }
}
