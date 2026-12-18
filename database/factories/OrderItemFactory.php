<?php

namespace Database\Factories;

use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    /**
     * @var class-string<OrderItem>
     */
    protected $model = OrderItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'menu_id' => Menu::query()->inRandomOrder()->value('id') ?? Menu::factory(),
            'menu_name' => null,
            'unit_price' => null,
            'quantity' => $this->faker->numberBetween(1, 3),
            'subtotal' => null,
            'notes' => $this->faker->boolean(20) ? $this->faker->sentence(3) : null,
            'status' => $this->faker->boolean(70) ? 'ready' : 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (OrderItem $item): void {
            if ($item->menu_name !== null && $item->unit_price !== null && $item->subtotal !== null) {
                return;
            }

            $menu = Menu::query()->find($item->menu_id);

            if ($menu === null) {
                return;
            }

            $item->menu_name = $menu->name;
            $item->unit_price = (int) $menu->price;
            $item->subtotal = $item->unit_price * $item->quantity;
        });
    }
}
