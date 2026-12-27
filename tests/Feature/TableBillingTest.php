<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RestaurantTable;
use App\Models\TableSession;
use App\Models\User;
use App\Services\BillService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TableBillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_multiple_orders_in_one_session_are_grouped_into_a_single_bill(): void
    {
        $kasir = User::factory()->kasir()->create();
        $category = Category::factory()->create();
        $menu = Menu::factory()->create([
            'category_id' => $category->id,
            'price' => 25000,
            'is_available' => true,
        ]);
        $table = RestaurantTable::factory()->create();

        $this->get(route('table.enter', ['token' => $table->qr_token]))
            ->assertRedirect(route('menu'));

        $this->post(route('cart.add', ['menu' => $menu->slug]), ['qty' => 1])
            ->assertRedirect();
        $this->post(route('checkout.store'), ['customer_name' => 'Tamu A'])
            ->assertRedirect();

        $firstOrder = Order::query()->latest('id')->firstOrFail();

        $this->post(route('cart.add', ['menu' => $menu->slug]), ['qty' => 2])
            ->assertRedirect();
        $this->post(route('checkout.store'), ['customer_name' => 'Tamu A'])
            ->assertRedirect();

        $secondOrder = Order::query()->latest('id')->firstOrFail();

        $this->assertSame($firstOrder->table_session_id, $secondOrder->table_session_id);
        $this->assertSame(2, Order::query()->where('table_session_id', $firstOrder->table_session_id)->count());

        $firstOrder->update(['status' => 'ready']);
        $secondOrder->update(['status' => 'ready']);

        $response = $this->post(route('order.bill', ['number' => $secondOrder->number]));

        $bill = Bill::query()->firstOrFail();

        $response->assertRedirect(route('bill.show', ['token' => $bill->access_token]));

        $this->assertSame('requested', $bill->status);
        $this->assertSame(2, $bill->orders()->count());

        $expectedSubtotal = (int) Order::query()
            ->where('table_session_id', $firstOrder->table_session_id)
            ->sum('subtotal');

        $this->assertSame($expectedSubtotal, $bill->subtotal);
        $this->assertSame((int) round($expectedSubtotal * 0.10), $bill->tax);
        $this->assertSame((int) round($expectedSubtotal * 0.05), $bill->service);
        $this->assertSame($bill->subtotal + $bill->tax + $bill->service, $bill->total);

        // Setelah tagihan diminta, tamu tidak bisa menambah pesanan.
        $this->post(route('cart.add', ['menu' => $menu->slug]), ['qty' => 1])
            ->assertRedirect(route('bill.show', ['token' => $bill->access_token]));

        $this->post(route('checkout.store'), ['customer_name' => 'Tamu A'])
            ->assertRedirect(route('bill.show', ['token' => $bill->access_token]));

        $this->get(route('bill.show', ['token' => $bill->access_token]))
            ->assertOk()
            ->assertSee('Menunggu Pembayaran');

        $this->actingAs($kasir)
            ->get(route('kasir.bills.index'))
            ->assertOk()
            ->assertSee('Meja '.$table->number);

        $this->actingAs($kasir)
            ->get(route('kasir.bills.show', $bill))
            ->assertOk()
            ->assertSee('Catat Pembayaran');

        // Order yang sudah masuk tagihan tidak bisa dibatalkan sepihak.
        $cancelResponse = $this->actingAs($kasir)
            ->post(route('kasir.order.cancel', $secondOrder));

        $cancelResponse->assertRedirect()->assertSessionHas('error');
        $this->assertSame('ready', $secondOrder->refresh()->status);

        $cashAmount = 10000;
        $qrisAmount = $bill->total - $cashAmount;

        $this->actingAs($kasir)
            ->post(route('kasir.bills.pay', $bill), [
                'payments' => [
                    [
                        'method' => 'cash',
                        'amount' => $cashAmount,
                        'tendered_amount' => 20000,
                    ],
                    [
                        'method' => 'qris',
                        'amount' => $qrisAmount,
                        'reference' => 'QRIS-TEST-001',
                    ],
                ],
            ])
            ->assertRedirect();

        $bill->refresh();

        $this->assertSame('paid', $bill->status);
        $this->assertSame(2, Payment::query()->where('bill_id', $bill->id)->count());

        $this->actingAs($kasir)
            ->get(route('kasir.bills.show', $bill))
            ->assertOk()
            ->assertSee('QRIS-TEST-001');

        $this->get(route('bill.show', ['token' => $bill->access_token]))
            ->assertOk()
            ->assertSee('Pembayaran sudah diterima');

        // Tagihan yang sudah lunas tetap menutup penambahan pesanan sampai meja ditutup.
        $this->post(route('cart.add', ['menu' => $menu->slug]), ['qty' => 1])
            ->assertRedirect(route('bill.show', ['token' => $bill->access_token]));

        $this->assertDatabaseHas('payments', [
            'bill_id' => $bill->id,
            'method' => 'cash',
            'amount' => $cashAmount,
            'tendered_amount' => 20000,
            'change_amount' => 10000,
            'reference' => null,
            'status' => 'paid',
        ]);

        $this->assertDatabaseHas('payments', [
            'bill_id' => $bill->id,
            'method' => 'qris',
            'amount' => $qrisAmount,
            'tendered_amount' => null,
            'change_amount' => null,
            'reference' => 'QRIS-TEST-001',
            'status' => 'paid',
        ]);

        $this->assertSame(
            2,
            Order::query()
                ->where('table_session_id', $firstOrder->table_session_id)
                ->where('payment_status', 'paid')
                ->count()
        );

        $this->actingAs($kasir)
            ->get(route('kasir.payments.index', ['search' => $table->number]))
            ->assertOk()
            ->assertSee('Tagihan Meja '.$table->number);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $firstOrder))
            ->assertOk()
            ->assertSee('Pembayaran mengikuti tagihan meja');

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['period' => 'month']))
            ->assertOk()
            ->assertSee('Pembayaran Lunas');
    }

    public function test_bill_request_is_rejected_while_session_has_unready_orders(): void
    {
        $table = RestaurantTable::factory()->create(['status' => 'occupied']);
        $session = TableSession::query()->create([
            'restaurant_table_id' => $table->id,
            'status' => 'open',
            'opened_at' => now(),
        ]);
        $order = $this->makeOrder($table, $session);

        foreach (['pending', 'confirmed', 'preparing'] as $status) {
            $order->update(['status' => $status]);
            $this->withSession(['table_id' => $table->id]);

            $response = $this->from(route('order.show', ['number' => $order->number]))
                ->post(route('order.bill', ['number' => $order->number]));

            $response->assertRedirect(route('order.show', ['number' => $order->number]));
            $response->assertSessionHas(
                'error',
                'Masih ada pesanan yang belum siap. Tunggu dapur menyelesaikan semua pesanan sebelum meminta tagihan.'
            );
            $this->assertSame(0, Bill::query()->count());
            $this->assertTrue($session->refresh()->isOpen());
        }
    }

    public function test_bill_request_succeeds_with_ready_and_cancelled_orders(): void
    {
        $table = RestaurantTable::factory()->create(['status' => 'occupied']);
        $session = TableSession::query()->create([
            'restaurant_table_id' => $table->id,
            'status' => 'open',
            'opened_at' => now(),
        ]);
        $readyOrder = $this->makeOrder($table, $session, ['status' => 'ready']);
        $cancelledOrder = $this->makeOrder($table, $session, ['status' => 'cancelled']);

        $this->withSession(['table_id' => $table->id]);

        $response = $this->post(route('order.bill', ['number' => $readyOrder->number]));

        $bill = Bill::query()->firstOrFail();

        $response->assertRedirect(route('bill.show', ['token' => $bill->access_token]));
        $this->assertSame('requested', $bill->status);
        $this->assertSame(1, $bill->orders()->count());
        $this->assertTrue($bill->orders()->where('orders.id', $readyOrder->id)->exists());
        $this->assertFalse($bill->orders()->where('orders.id', $cancelledOrder->id)->exists());
    }

    public function test_card_and_qris_payments_require_a_reference(): void
    {
        $kasir = User::factory()->kasir()->create();
        $table = RestaurantTable::factory()->create(['status' => 'occupied']);
        $session = TableSession::query()->create([
            'restaurant_table_id' => $table->id,
            'status' => 'open',
            'opened_at' => now(),
        ]);
        $order = $this->makeOrder($table, $session);
        $bill = $this->makeBill($session, $order);

        foreach (['card', 'qris'] as $method) {
            $response = $this->actingAs($kasir)
                ->from(route('kasir.bills.show', $bill))
                ->post(route('kasir.bills.pay', $bill), [
                    'payments' => [[
                        'method' => $method,
                        'amount' => $bill->total,
                        'reference' => '   ',
                    ]],
                ]);

            $response->assertRedirect(route('kasir.bills.show', $bill));
            $response->assertSessionHasErrors('payments');
            $this->assertSame('requested', $bill->refresh()->status);
            $this->assertSame(0, Payment::query()->count());
        }

        $response = $this->actingAs($kasir)
            ->from(route('kasir.bills.show', $bill))
            ->post(route('kasir.bills.pay', $bill), [
                'payments' => [[
                    'method' => 'qris',
                    'amount' => $bill->total,
                    'reference' => str_repeat('A', 65),
                ]],
            ]);

        $response->assertSessionHasErrors('payments.0.reference');
        $this->assertSame('requested', $bill->refresh()->status);
        $this->assertSame(0, Payment::query()->count());
    }

    public function test_bill_cannot_be_paid_or_closed_before_orders_are_ready(): void
    {
        $kasir = User::factory()->kasir()->create();
        $table = RestaurantTable::factory()->create(['status' => 'occupied']);
        $session = TableSession::query()->create([
            'restaurant_table_id' => $table->id,
            'status' => 'open',
            'opened_at' => now(),
        ]);
        $order = $this->makeOrder($table, $session, [
            'status' => 'preparing',
            'payment_status' => 'unpaid',
        ]);
        $bill = $this->makeBill($session, $order);

        $response = $this->actingAs($kasir)
            ->post(route('kasir.bills.close', $bill))
            ->assertRedirect();

        $response->assertSessionHas('error');
        $this->assertFalse($session->refresh()->isClosed());

        $this->actingAs($kasir)
            ->get(route('kasir.bills.show', $bill))
            ->assertOk()
            ->assertSee('Pembayaran baru bisa dicatat setelah semua pesanan di tagihan ini siap.');

        $response = $this->actingAs($kasir)
            ->from(route('kasir.bills.show', $bill))
            ->post(route('kasir.bills.pay', $bill), [
                'payments' => [[
                    'method' => 'cash',
                    'amount' => $bill->total,
                    'tendered_amount' => $bill->total,
                ]],
            ]);

        $response->assertRedirect(route('kasir.bills.show', $bill));
        $response->assertSessionHas(
            'error',
            'Masih ada pesanan yang belum siap. Tunggu dapur menyelesaikan semua pesanan di tagihan ini.'
        );
        $this->assertSame('requested', $bill->refresh()->status);
        $this->assertSame(0, Payment::query()->count());

        $order->update(['status' => 'ready']);

        $this->actingAs($kasir)
            ->post(route('kasir.bills.pay', $bill), [
                'payments' => [[
                    'method' => 'cash',
                    'amount' => $bill->total,
                    'tendered_amount' => $bill->total,
                ]],
            ])
            ->assertRedirect();

        $this->assertSame('paid', $bill->refresh()->status);

        $this->actingAs($kasir)
            ->get(route('kasir.bills.show', $bill))
            ->assertOk()
            ->assertSee('Tutup Meja');

        $this->actingAs($kasir)
            ->post(route('kasir.bills.close', $bill))
            ->assertRedirect(route('kasir.bills.index'));

        $session->refresh();
        $order->refresh();

        $this->assertTrue($session->isClosed());
        $this->assertSame('closed', $session->status);
        $this->assertNotNull($session->closed_at);
        $this->assertSame($kasir->id, $session->closed_by);
        $this->assertSame('completed', $order->status);
        $this->assertSame('available', $table->refresh()->status);

        $this->actingAs($kasir)
            ->get(route('kasir.bills.show', $bill))
            ->assertOk()
            ->assertSee('Meja sudah ditutup');
    }

    public function test_cancelled_orders_do_not_block_bill_payment(): void
    {
        $kasir = User::factory()->kasir()->create();
        $table = RestaurantTable::factory()->create(['status' => 'occupied']);
        $session = TableSession::query()->create([
            'restaurant_table_id' => $table->id,
            'status' => 'open',
            'opened_at' => now(),
        ]);
        $readyOrder = $this->makeOrder($table, $session, ['status' => 'ready']);
        $cancelledOrder = $this->makeOrder($table, $session, ['status' => 'cancelled']);
        $bill = $this->makeBillForOrders($session, [$readyOrder, $cancelledOrder]);

        $this->actingAs($kasir)
            ->post(route('kasir.bills.pay', $bill), [
                'payments' => [[
                    'method' => 'cash',
                    'amount' => $bill->total,
                    'tendered_amount' => $bill->total,
                ]],
            ])
            ->assertRedirect();

        $this->assertSame('paid', $bill->refresh()->status);
        $this->assertSame(1, Payment::query()->where('bill_id', $bill->id)->count());
    }

    public function test_session_order_cannot_be_paid_per_order(): void
    {
        $kasir = User::factory()->kasir()->create();
        $table = RestaurantTable::factory()->create(['status' => 'occupied']);
        $session = TableSession::query()->create([
            'restaurant_table_id' => $table->id,
            'status' => 'open',
            'opened_at' => now(),
        ]);
        $order = $this->makeOrder($table, $session);

        $response = $this->actingAs($kasir)
            ->post(route('kasir.order.pay', $order))
            ->assertRedirect();

        $response->assertSessionHas('error');
        $this->assertSame('unpaid', $order->refresh()->payment_status);
        $this->assertSame(0, Payment::query()->count());
    }

    public function test_closed_session_status_is_exposed_in_order_polling(): void
    {
        $kasir = User::factory()->kasir()->create();
        $table = RestaurantTable::factory()->create(['status' => 'occupied']);
        $session = TableSession::query()->create([
            'restaurant_table_id' => $table->id,
            'status' => 'open',
            'opened_at' => now(),
        ]);
        $order = $this->makeOrder($table, $session, ['status' => 'ready']);
        $bill = $this->makeBill($session, $order);
        $billService = app(BillService::class);

        $bill = $billService->pay($bill, [
            [
                'method' => 'cash',
                'amount' => $bill->total,
                'tendered_amount' => $bill->total,
            ],
        ], $kasir);

        $billService->close($bill, $kasir);

        $this->getJson(route('order.status', ['number' => $order->number]))
            ->assertOk()
            ->assertJson([
                'status' => 'completed',
                'payment_status' => 'paid',
                'session_status' => 'closed',
            ]);

        $this->assertDatabaseHas('table_sessions', [
            'id' => $session->id,
            'status' => 'closed',
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'completed',
            'payment_status' => 'paid',
        ]);
    }

    private function makeOrder(RestaurantTable $table, TableSession $session, array $attributes = []): Order
    {
        return Order::query()->create(array_merge([
            'number' => 'ORD-261213-'.str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT),
            'table_id' => $table->id,
            'table_session_id' => $session->id,
            'customer_name' => 'Tamu Meja',
            'status' => 'ready',
            'payment_status' => 'unpaid',
            'subtotal' => 25000,
            'tax' => 2500,
            'service' => 1250,
            'total' => 28750,
            'access_token' => (string) Str::uuid(),
        ], $attributes));
    }

    private function makeBill(TableSession $session, Order $order): Bill
    {
        return $this->makeBillForOrders($session, [$order]);
    }

    /**
     * @param  array<int, Order>  $orders
     */
    private function makeBillForOrders(TableSession $session, array $orders): Bill
    {
        $subtotal = (int) collect($orders)->sum('subtotal');
        $tax = (int) collect($orders)->sum('tax');
        $service = (int) collect($orders)->sum('service');
        $total = (int) collect($orders)->sum('total');

        $bill = Bill::query()->create([
            'table_session_id' => $session->id,
            'access_token' => (string) Str::uuid(),
            'status' => 'requested',
            'subtotal' => $subtotal,
            'tax_rate' => 0.10,
            'service_rate' => 0.05,
            'tax' => $tax,
            'service' => $service,
            'total' => $total,
            'requested_at' => now(),
        ]);

        foreach ($orders as $order) {
            $bill->orders()->attach($order->id, ['subtotal' => $order->subtotal]);
        }

        return $bill;
    }
}
