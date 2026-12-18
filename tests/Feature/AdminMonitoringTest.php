<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_order_monitoring(): void
    {
        $admin = User::factory()->admin()->create();
        $order = Order::factory()->create([
            'created_at' => now(),
            'status' => 'completed',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee($order->number);
    }

    public function test_admin_can_view_booking_monitoring(): void
    {
        $admin = User::factory()->admin()->create();
        $booking = Booking::factory()->create([
            'booking_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertSee($booking->code);
    }

    public function test_admin_can_view_monitoring_details(): void
    {
        $admin = User::factory()->admin()->create();
        $order = Order::factory()->create(['created_at' => now()]);
        $booking = Booking::factory()->create(['booking_date' => now()->toDateString()]);

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee($order->number);

        $this->actingAs($admin)
            ->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertSee($booking->code);
    }

    public function test_admin_cannot_access_kasir_or_kitchen_operations(): void
    {
        $admin = User::factory()->admin()->create();
        $order = Order::factory()->create(['status' => 'pending']);
        $booking = Booking::factory()->create(['status' => 'pending']);

        $this->actingAs($admin)->get(route('kasir.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('kitchen.index'))->assertForbidden();
        $this->actingAs($admin)->post(route('kasir.order.confirm', $order))->assertForbidden();
        $this->actingAs($admin)->post(route('kasir.booking.approve', $booking))->assertForbidden();
    }

    public function test_kasir_cannot_access_admin_monitoring(): void
    {
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)->get(route('admin.orders.index'))->assertForbidden();
        $this->actingAs($kasir)->get(route('admin.bookings.index'))->assertForbidden();
    }

    public function test_order_monitoring_filters_by_status_and_search(): void
    {
        $admin = User::factory()->admin()->create();
        $match = Order::factory()->create([
            'created_at' => now(),
            'status' => 'pending',
            'customer_name' => 'Budi',
        ]);
        $other = Order::factory()->create([
            'created_at' => now(),
            'status' => 'completed',
            'customer_name' => 'Siti',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.orders.index', [
                'period' => 'custom',
                'from' => now()->toDateString(),
                'to' => now()->toDateString(),
                'status' => 'pending',
                'search' => 'Budi',
            ]))
            ->assertOk()
            ->assertSee($match->number)
            ->assertDontSee($other->number);
    }

    public function test_admin_can_filter_reports_by_period_and_group(): void
    {
        $admin = User::factory()->admin()->create();
        Order::factory()->create([
            'created_at' => now(),
            'status' => 'completed',
            'payment_status' => 'paid',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reports.index', [
                'period' => 'today',
                'group' => 'daily',
            ]))
            ->assertOk()
            ->assertSee('Rekap Harian');
    }
}
