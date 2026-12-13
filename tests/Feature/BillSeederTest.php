<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RestaurantTable;
use App\Models\TableSession;
use App\Models\User;
use Database\Seeders\BillSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_bill_seeder_populates_active_table_bills_without_filling_every_session(): void
    {
        $kasir = User::factory()->kasir()->create();

        for ($index = 0; $index < 4; $index++) {
            $table = RestaurantTable::factory()->create([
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
                'number' => sprintf('ORD-SEED-%03d', $index + 1),
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'subtotal' => 100000,
                'tax' => 10000,
                'service' => 5000,
                'total' => 115000,
                'created_at' => now()->subMinutes(30),
            ]);
        }

        $this->seed(BillSeeder::class);

        $this->assertSame(2, Bill::query()->count());
        $this->assertSame(1, Bill::query()->where('status', 'requested')->count());
        $this->assertSame(1, Bill::query()->where('status', 'paid')->count());
        $this->assertSame(2, TableSession::query()->whereDoesntHave('bill')->count());
        $this->assertSame(2, Payment::query()->whereNotNull('bill_id')->count());

        $paidBill = Bill::query()->where('status', 'paid')->firstOrFail();
        $this->assertSame(0, $paidBill->orders()->where('payment_status', 'unpaid')->count());

        $firstTable = Bill::query()->firstOrFail()->tableSession->table;

        $this->actingAs($kasir)
            ->get(route('kasir.bills.index'))
            ->assertOk()
            ->assertSee('Meja '.$firstTable->number);
    }
}
