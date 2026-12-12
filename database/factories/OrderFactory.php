<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\RestaurantTable;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * @var class-string<Order>
     */
    protected $model = Order::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $createdAt = $this->faker->dateTimeBetween(
            '2026-10-01 10:00:00',
            '2026-12-12 21:00:00'
        );

        $status = $this->faker->randomElement([
            ...array_fill(0, 20, 'pending'),
            ...array_fill(0, 10, 'confirmed'),
            ...array_fill(0, 10, 'preparing'),
            ...array_fill(0, 10, 'ready'),
            ...array_fill(0, 40, 'completed'),
            ...array_fill(0, 10, 'cancelled'),
        ]);

        $paymentStatus = match ($status) {
            'completed' => 'paid',
            'cancelled' => 'unpaid',
            default => $this->faker->boolean(50) ? 'paid' : 'unpaid',
        };

        $subtotal = $this->faker->numberBetween(50000, 500000);
        $tax = (int) round($subtotal * 0.10);
        $service = (int) round($subtotal * 0.05);

        $confirmedAt = in_array($status, ['confirmed', 'preparing', 'ready', 'completed'], true)
            ? (clone $createdAt)->modify('+'.$this->faker->numberBetween(1, 20).' minutes')
            : null;

        $completedAt = $status === 'completed' && $confirmedAt !== null
            ? (clone $confirmedAt)->modify('+'.$this->faker->numberBetween(15, 75).' minutes')
            : null;

        $cancelledAt = $status === 'cancelled'
            ? (clone $createdAt)->modify('+'.$this->faker->numberBetween(5, 45).' minutes')
            : null;

        $confirmedBy = $confirmedAt !== null
            ? User::query()
                ->whereIn('role', ['admin', 'kasir'])
                ->inRandomOrder()
                ->value('id')
            : null;

        $sequence = Order::query()
            ->whereDate('created_at', $createdAt->format('Y-m-d'))
            ->count() + 1;

        return [
            'number' => sprintf('ORD-%s-%03d', $createdAt->format('ymd'), $sequence),
            'table_id' => RestaurantTable::query()->inRandomOrder()->value('id')
                ?? RestaurantTable::factory(),
            'customer_name' => $this->faker->name(),
            'status' => $status,
            'payment_status' => $paymentStatus,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'service' => $service,
            'total' => $subtotal + $tax + $service,
            'confirmed_by' => $confirmedBy,
            'confirmed_at' => $confirmedAt,
            'completed_at' => $completedAt,
            'cancelled_at' => $cancelledAt,
            'cancel_reason' => $cancelledAt !== null
                ? $this->faker->randomElement([
                    'Tamu membatalkan pesanan',
                    'Meja tidak tersedia',
                    'Perubahan rencana tamu',
                    'Waktu tunggu terlalu lama',
                ])
                : null,
            'access_token' => Str::uuid(),
            'created_at' => $createdAt,
            'updated_at' => $completedAt ?? $cancelledAt ?? $confirmedAt ?? $createdAt,
        ];
    }
}
