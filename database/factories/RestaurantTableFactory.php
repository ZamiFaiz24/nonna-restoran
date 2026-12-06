<?php

namespace Database\Factories;

use App\Models\RestaurantTable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class RestaurantTableFactory extends Factory
{
    protected $model = RestaurantTable::class;

    public function definition(): array
    {
        return [
            'number' => str_pad(fake()->unique()->numberBetween(1, 20), 2, '0', STR_PAD_LEFT),
            'name' => fake()->optional()->word(),
            'capacity' => fake()->randomElement([2, 4, 6]),
            'qr_token' => Str::uuid(),
            'status' => 'available',
        ];
    }

    public function occupied(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => 'occupied',
        ]);
    }
}
