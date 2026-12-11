<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\RestaurantTable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class BookingFactory extends Factory
{
    protected $model = Booking::class;

    public function definition(): array
    {
        $date = fake()->dateTimeBetween('+1 day', '+30 days')->format('Y-m-d');
        $time = fake()->randomElement(['09:00', '09:30', '10:00', '10:30', '11:00', '19:00', '19:30', '20:00', '20:30', '21:00']);

        return [
            'code' => 'BK-' . date('ymd', strtotime($date)) . '-' . str_pad((string) fake()->numberBetween(1, 999), 3, '0', STR_PAD_LEFT),
            'name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->optional()->safeEmail(),
            'booking_date' => $date,
            'booking_time' => $time,
            'guests' => fake()->numberBetween(1, 20),
            'table_id' => RestaurantTable::inRandomOrder()->first()?->id,
            'status' => fake()->randomElement(['pending', 'confirmed', 'cancelled']),
            'notes' => fake()->optional()->sentence(),
            'handled_by' => null,
            'handled_at' => null,
            'cancel_reason' => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => 'pending',
        ]);
    }

    public function confirmed(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => 'confirmed',
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => 'cancelled',
        ]);
    }
}
