<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Models\TableSession;
use App\Models\User;
use App\Services\BillService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KasirFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_status_filter_is_kept_after_an_action(): void
    {
        $kasir = User::factory()->kasir()->create();
        $table = RestaurantTable::factory()->create();

        $pending = Order::factory()->create([
            'table_id' => $table->id,
            'number' => 'ORD-TEST-001',
            'customer_name' => 'Tamu Pending',
            'status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        $confirmed = Order::factory()->create([
            'table_id' => $table->id,
            'number' => 'ORD-TEST-002',
            'customer_name' => 'Tamu Confirmed',
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($kasir)
            ->get(route('kasir.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('ORD-TEST-001')
            ->assertDontSee('ORD-TEST-002');

        $this->actingAs($kasir)
            ->from(route('kasir.index', ['status' => 'pending']))
            ->post(route('kasir.order.confirm', $pending))
            ->assertRedirect(route('kasir.index', ['status' => 'pending']));

        $this->assertSame('confirmed', $pending->refresh()->status);
        $this->assertSame('confirmed', $confirmed->status);
    }

    public function test_bill_page_filters_by_status_and_table_search(): void
    {
        $kasir = User::factory()->kasir()->create();
        $bills = app(BillService::class);

        [$requestedBill, $requestedTable] = $this->createBillForTable('A1', 'Area A', $bills);
        [$paidBill, $paidTable] = $this->createBillForTable('B2', 'Area B', $bills);
        [$otherRequestedBill, $otherTable] = $this->createBillForTable('C3', 'Area C', $bills);

        $bills->pay($paidBill, [[
            'method' => 'cash',
            'amount' => $paidBill->total,
            'tendered_amount' => $paidBill->total,
        ]], $kasir);

        $this->actingAs($kasir)
            ->get(route('kasir.bills.index', ['status' => 'requested']))
            ->assertOk()
            ->assertSee('Meja '.$requestedTable->number)
            ->assertSee('Meja '.$otherTable->number)
            ->assertDontSee('Meja '.$paidTable->number);

        $this->actingAs($kasir)
            ->get(route('kasir.bills.index', ['q' => 'B2']))
            ->assertOk()
            ->assertSee('Meja '.$paidTable->number)
            ->assertDontSee('Meja '.$requestedTable->number)
            ->assertDontSee('Meja '.$otherTable->number);

        $this->assertSame('requested', $requestedBill->refresh()->status);
        $this->assertSame('paid', $paidBill->refresh()->status);
        $this->assertSame('requested', $otherRequestedBill->refresh()->status);
    }

    /**
     * @return array{0: Bill, 1: RestaurantTable}
     */
    private function createBillForTable(string $number, string $name, BillService $bills): array
    {
        $table = RestaurantTable::factory()->create([
            'number' => $number,
            'name' => $name,
            'status' => 'occupied',
        ]);

        $session = TableSession::query()->create([
            'restaurant_table_id' => $table->id,
            'status' => 'open',
            'opened_at' => now()->subHour(),
        ]);

        Order::factory()->create([
            'table_id' => $table->id,
            'table_session_id' => $session->id,
            'number' => 'ORD-'.$number.'-001',
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'subtotal' => 50000,
            'tax' => 5000,
            'service' => 2500,
            'total' => 57500,
            'created_at' => now()->subMinutes(30),
        ]);

        return [$bills->request($session), $table];
    }
}
