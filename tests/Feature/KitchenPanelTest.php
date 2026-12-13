<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RestaurantTable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class KitchenPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_kitchen_board_only_shows_confirmed_and_preparing_orders(): void
    {
        $kitchen = User::factory()->kitchen()->create();
        $table = RestaurantTable::factory()->create(['number' => 'K1']);
        $menu = $this->createMenu();

        $confirmed = Order::factory()->create([
            'table_id' => $table->id,
            'number' => 'ORD-KITCHEN-001',
            'customer_name' => 'Tamu Konfirmasi',
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
            'confirmed_at' => now()->subMinutes(5),
            'created_at' => now()->subMinutes(10),
        ]);

        OrderItem::factory()->create([
            'order_id' => $confirmed->id,
            'menu_id' => $menu->id,
            'menu_name' => $menu->name,
            'unit_price' => 25000,
            'quantity' => 2,
            'subtotal' => 50000,
            'status' => 'pending',
            'notes' => 'Tanpa gula',
        ]);

        $preparing = Order::factory()->create([
            'table_id' => $table->id,
            'number' => 'ORD-KITCHEN-002',
            'customer_name' => 'Tamu Diproses',
            'status' => 'preparing',
            'payment_status' => 'unpaid',
            'confirmed_at' => now()->subMinutes(20),
            'created_at' => now()->subMinutes(25),
        ]);

        OrderItem::factory()->create([
            'order_id' => $preparing->id,
            'menu_id' => $menu->id,
            'menu_name' => $menu->name,
            'unit_price' => 25000,
            'quantity' => 1,
            'subtotal' => 25000,
            'status' => 'pending',
        ]);

        $ready = Order::factory()->create([
            'table_id' => $table->id,
            'number' => 'ORD-KITCHEN-003',
            'status' => 'ready',
            'payment_status' => 'unpaid',
            'confirmed_at' => now()->subMinutes(30),
        ]);

        $pending = Order::factory()->create([
            'table_id' => $table->id,
            'number' => 'ORD-KITCHEN-004',
            'status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($kitchen)
            ->get(route('kitchen.index'))
            ->assertOk()
            ->assertSee('Antrean Dapur')
            ->assertSee('ORD-KITCHEN-001')
            ->assertSee('ORD-KITCHEN-002')
            ->assertSee('Mulai Pesanan')
            ->assertSee('Tandai Siap')
            ->assertDontSee($ready->number)
            ->assertDontSee($pending->number);
    }

    public function test_kitchen_history_filters_by_activity_time_and_searches_related_fields(): void
    {
        $kitchen = User::factory()->kitchen()->create();
        $menu = $this->createMenu();

        $tableA = RestaurantTable::factory()->create([
            'number' => 'A1',
            'name' => 'Area A',
        ]);

        $tableB = RestaurantTable::factory()->create([
            'number' => 'B2',
            'name' => 'Area B',
        ]);

        $completed = Order::factory()->create([
            'table_id' => $tableA->id,
            'number' => 'ORD-HISTORY-001',
            'customer_name' => 'Budi',
            'status' => 'completed',
            'payment_status' => 'paid',
            'created_at' => Carbon::parse('2026-01-01 10:00:00'),
            'completed_at' => Carbon::parse('2026-02-10 12:00:00'),
            'updated_at' => Carbon::parse('2026-02-10 12:00:00'),
        ]);

        OrderItem::factory()->create([
            'order_id' => $completed->id,
            'menu_id' => $menu->id,
            'menu_name' => $menu->name,
            'unit_price' => 25000,
            'quantity' => 2,
            'subtotal' => 50000,
            'status' => 'ready',
        ]);

        $ready = Order::factory()->create([
            'table_id' => $tableB->id,
            'number' => 'ORD-HISTORY-002',
            'customer_name' => 'Siti',
            'status' => 'ready',
            'payment_status' => 'unpaid',
            'created_at' => Carbon::parse('2026-01-02 10:00:00'),
            'completed_at' => null,
            'updated_at' => Carbon::parse('2026-02-11 09:00:00'),
        ]);

        OrderItem::factory()->create([
            'order_id' => $ready->id,
            'menu_id' => $menu->id,
            'menu_name' => $menu->name,
            'unit_price' => 25000,
            'quantity' => 1,
            'subtotal' => 25000,
            'status' => 'ready',
        ]);

        $this->actingAs($kitchen)
            ->get(route('kitchen.history.index', [
                'from' => '2026-02-10',
                'to' => '2026-02-10',
            ]))
            ->assertOk()
            ->assertSee('ORD-HISTORY-001')
            ->assertDontSee('ORD-HISTORY-002');

        $this->actingAs($kitchen)
            ->get(route('kitchen.history.index', ['search' => 'Budi']))
            ->assertOk()
            ->assertSee('ORD-HISTORY-001')
            ->assertDontSee('ORD-HISTORY-002');

        $this->actingAs($kitchen)
            ->get(route('kitchen.history.index', ['search' => 'B2']))
            ->assertOk()
            ->assertSee('ORD-HISTORY-002')
            ->assertDontSee('ORD-HISTORY-001');
    }

    private function createMenu(): Menu
    {
        $category = Category::factory()->create();

        return Menu::factory()->create([
            'category_id' => $category->id,
            'name' => 'Nasi Goreng Dapur',
            'price' => 25000,
            'is_available' => true,
        ]);
    }
}
