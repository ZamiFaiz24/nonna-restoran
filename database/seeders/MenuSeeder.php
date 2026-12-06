<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Category::all()->keyBy('slug');

        $menus = [
            // Antipasti
            [
                'category' => 'antipasti',
                'name' => 'Bruschetta Pomodoro',
                'slug' => 'bruschetta-pomodoro',
                'description' => 'Roti panggang, tomat segar, basil, dan minyak zaitun.',
                'price' => 45000,
                'image' => 'bruschetta.webp',
                'is_available' => true,
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'category' => 'antipasti',
                'name' => 'Insalata Caprese',
                'slug' => 'insalata-caprese',
                'description' => 'Mozzarella, tomat, basil, dan balsamic glaze.',
                'price' => 55000,
                'image' => 'caprese.webp',
                'is_available' => true,
                'is_featured' => false,
                'sort_order' => 2,
            ],
            // Pasta
            [
                'category' => 'pasta',
                'name' => 'Spaghetti Carbonara',
                'slug' => 'spaghetti-carbonara',
                'description' => 'Telur, pecorino, pancetta, dan lada hitam.',
                'price' => 85000,
                'image' => 'pasta-carbonara.webp',
                'is_available' => true,
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'category' => 'pasta',
                'name' => 'Penne all\'Arrabbiata',
                'slug' => 'penne-arrabbiata',
                'description' => 'Saus tomat pedas dengan bawang putih dan cabai.',
                'price' => 75000,
                'image' => 'pasta-arrabbiata.webp',
                'is_available' => true,
                'is_featured' => false,
                'sort_order' => 2,
            ],
            // Pizza
            [
                'category' => 'pizza',
                'name' => 'Pizza Margherita',
                'slug' => 'pizza-margherita',
                'description' => 'Tomat, mozzarella, basil, dan minyak zaitun.',
                'price' => 85000,
                'image' => 'pizza-margherita.webp',
                'is_available' => true,
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'category' => 'pizza',
                'name' => 'Pizza Diavola',
                'slug' => 'pizza-diavola',
                'description' => 'Salami pedas, mozzarella, dan cabai.',
                'price' => 95000,
                'image' => 'pizza-diavola.webp',
                'is_available' => true,
                'is_featured' => false,
                'sort_order' => 2,
            ],
            // Secondi
            [
                'category' => 'secondi',
                'name' => 'Tagliata di Manzo',
                'slug' => 'tagliata-di-manzo',
                'description' => 'Sirloin panggang, rosemary, dan kentang.',
                'price' => 145000,
                'image' => 'tagliata.webp',
                'is_available' => true,
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'category' => 'secondi',
                'name' => 'Pollo alla Cacciatora',
                'slug' => 'pollo-alla-cacciatora',
                'description' => 'Ayam dengan tomat, zaitun, dan basil.',
                'price' => 90000,
                'image' => 'pollo-cacciatora.webp',
                'is_available' => true,
                'is_featured' => false,
                'sort_order' => 2,
            ],
            [
                'category' => 'secondi',
                'name' => 'Gamberi alla Griglia',
                'slug' => 'gamberi-alla-griglia',
                'description' => 'Udang panggang, lemon, dan herbs.',
                'price' => 110000,
                'image' => 'gamberi.webp',
                'is_available' => true,
                'is_featured' => false,
                'sort_order' => 3,
            ],
            // Dolci
            [
                'category' => 'dolci',
                'name' => 'Tiramisu',
                'slug' => 'tiramisu',
                'description' => 'Mascarpone, kopi, dan kakao.',
                'price' => 45000,
                'image' => 'tiramisu.webp',
                'is_available' => true,
                'is_featured' => false,
                'sort_order' => 1,
            ],
        ];

        foreach ($menus as $data) {
            $category = $categories->get($data['category']);
            Menu::create([
                'category_id' => $category->id,
                'name' => $data['name'],
                'slug' => $data['slug'],
                'description' => $data['description'],
                'price' => $data['price'],
                'image' => $data['image'],
                'is_available' => $data['is_available'],
                'is_featured' => $data['is_featured'],
                'sort_order' => $data['sort_order'],
            ]);
        }
    }
}
