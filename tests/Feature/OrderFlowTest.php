<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Services\OrderNumberGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_order_flow_end_to_end(): void
    {
        $kasir = User::factory()->kasir()->create();
        $kitchen = User::factory()->kitchen()->create();

        $category = Category::factory()->create();
        $menu = Menu::factory()->create([
            'category_id' => $category->id,
            'price' => 25000,
            'is_available' => true,
        ]);
        $table = RestaurantTable::factory()->create();

        $this->get(route('table.enter', ['token' => $table->qr_token]))
            ->assertRedirect(route('menu'));

        $this->assertSame($table->id, session('table_id'));

        $this->post(route('cart.add', ['menu' => $menu->slug]), [
            'qty' => 2,
            'note' => 'Tanpa gula',
        ])->assertRedirect();

        $cart = session('cart.'.$table->id);

        $this->assertIsArray($cart);
        $this->assertArrayHasKey($menu->slug, $cart);
        $this->assertSame(2, $cart[$menu->slug]['qty']);

        $this->post(route('checkout.store'), [
            'customer_name' => 'Budi',
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();

        $this->assertSame($table->id, $order->table_id);
        $this->assertNotNull($order->table_session_id);
        $this->assertSame('Budi', $order->customer_name);
        $this->assertSame('pending', $order->status);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertMatchesRegularExpression('/^ORD-\d{6}-\d{3}$/', $order->number);
        $this->assertSame($order->subtotal + $order->tax + $order->service, $order->total);
        $this->assertEmpty(session('cart.'.$table->id));

        $this->actingAs($kasir)
            ->post(route('kasir.order.confirm', $order))
            ->assertRedirect();

        $order->refresh();

        $this->assertSame('confirmed', $order->status);
        $this->assertSame($kasir->id, $order->confirmed_by);
        $this->assertNotNull($order->confirmed_at);

        $this->actingAs($kitchen)
            ->post(route('kitchen.order.start', $order))
            ->assertRedirect();

        $order->refresh();

        $this->assertSame('preparing', $order->status);

        $item = $order->items()->firstOrFail();

        $this->actingAs($kitchen)
            ->post(route('kitchen.order.item-ready', [$order, $item]))
            ->assertRedirect();

        $item->refresh();
        $order->refresh();

        $this->assertSame('ready', $item->status);
        $this->assertSame('ready', $order->status);

        $this->actingAs($kitchen)
            ->post(route('kitchen.order.ready', $order))
            ->assertRedirect();

        $order->refresh();

        $this->assertSame('ready', $order->status);

        $this->post(route('order.bill', ['number' => $order->number]))
            ->assertRedirect();

        $bill = Bill::query()
            ->where('table_session_id', $order->table_session_id)
            ->firstOrFail();

        $this->assertSame('requested', $bill->status);
        $this->assertSame($order->total, $bill->total);

        $this->actingAs($kasir)
            ->post(route('kasir.bills.pay', $bill), [
                'payments' => [[
                    'method' => 'cash',
                    'amount' => $bill->total,
                    'tendered_amount' => $bill->total + 10000,
                ]],
            ])
            ->assertRedirect();

        $bill->refresh();
        $order->refresh();

        $this->assertSame('paid', $bill->status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertDatabaseHas('payments', [
            'bill_id' => $bill->id,
            'order_id' => null,
            'method' => 'cash',
            'amount' => $bill->total,
            'change_amount' => 10000,
            'status' => 'paid',
            'received_by' => $kasir->id,
        ]);

        $this->actingAs($kasir)
            ->post(route('kasir.bills.close', $bill))
            ->assertRedirect(route('kasir.bills.index'));

        $order->refresh();
        $bill->refresh();

        $this->assertSame('completed', $order->status);
        $this->assertNotNull($order->completed_at);
        $this->assertSame('closed', $bill->tableSession->status);
        $this->assertNotNull($bill->tableSession->closed_at);
        $this->assertSame('available', $table->refresh()->status);

        $this->get(route('order.show', ['number' => $order->number]))
            ->assertOk()
            ->assertSee('Selesai');
    }

    public function test_cashier_can_pay_and_complete_ready_order(): void
    {
        $kasir = User::factory()->kasir()->create();
        $table = RestaurantTable::factory()->create();

        $order = Order::query()->create([
            'number' => 'ORD-261212-099',
            'table_id' => $table->id,
            'customer_name' => 'Budi',
            'status' => 'ready',
            'payment_status' => 'unpaid',
            'subtotal' => 25000,
            'tax' => 2500,
            'service' => 1250,
            'total' => 28750,
            'access_token' => (string) Str::uuid(),
        ]);

        $this->actingAs($kasir)
            ->get(route('kasir.index'))
            ->assertOk()
            ->assertSee('Bayar');

        $this->actingAs($kasir)
            ->post(route('kasir.order.pay', $order))
            ->assertRedirect();

        $order->refresh();

        $this->assertSame('paid', $order->payment_status);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'status' => 'paid',
            'received_by' => $kasir->id,
        ]);

        $this->actingAs($kasir)
            ->post(route('kasir.order.complete', $order))
            ->assertRedirect();

        $order->refresh();

        $this->assertSame('completed', $order->status);
        $this->assertNotNull($order->completed_at);
    }

    public function test_kitchen_cannot_access_kasir_panel(): void
    {
        $kitchen = User::factory()->kitchen()->create();

        $this->actingAs($kitchen)
            ->get(route('kasir.index'))
            ->assertForbidden();
    }

    public function test_kasir_cannot_access_kitchen_panel(): void
    {
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)
            ->get(route('kitchen.index'))
            ->assertForbidden();
    }

    public function test_order_status_json_polling(): void
    {
        $table = RestaurantTable::factory()->create();

        $order = Order::query()->create([
            'number' => 'ORD-260101-001',
            'table_id' => $table->id,
            'customer_name' => 'Budi',
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
            'subtotal' => 25000,
            'tax' => 2500,
            'service' => 1250,
            'total' => 28750,
            'access_token' => (string) Str::uuid(),
        ]);

        $this->getJson(route('order.status', ['number' => $order->number]))
            ->assertOk()
            ->assertExactJson([
                'status' => 'confirmed',
                'payment_status' => 'unpaid',
                'session_status' => null,
                'can_request_bill' => false,
                'bill_url' => null,
            ]);
    }

    public function test_checkout_empty_cart_redirects(): void
    {
        $table = RestaurantTable::factory()->create();

        $this->withSession(['table_id' => $table->id])
            ->post(route('checkout.store'), [
                'customer_name' => 'Budi',
            ])
            ->assertRedirect(route('cart'));
    }

    public function test_order_number_format(): void
    {
        $number = OrderNumberGenerator::generate();

        $this->assertMatchesRegularExpression('/^ORD-\d{6}-\d{3}$/', $number);
    }
}
