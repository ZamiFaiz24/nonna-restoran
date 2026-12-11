<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\RestaurantTable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_submit_booking_valid(): void
    {
        $table = RestaurantTable::factory()->create();

        $response = $this->withSession(['table_id' => $table->id])
            ->post(route('booking.store'), $this->validBookingPayload());

        $booking = Booking::query()->firstOrFail();

        $response->assertRedirect(route('booking.show', ['code' => $booking->code]));
        $this->assertSame('pending', $booking->status);
        $this->assertMatchesRegularExpression('/^BK-\d{6}-\d{3}$/', $booking->code);
        $this->assertEquals($table->id, $booking->table_id);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'code' => $booking->code,
            'status' => 'pending',
            'table_id' => $table->id,
        ]);
    }

    public function test_submit_booking_past_date(): void
    {
        $response = $this->post(route('booking.store'), $this->validBookingPayload([
            'booking_date' => now()->subDay()->toDateString(),
        ]));

        $response->assertSessionHasErrors('booking_date');
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_submit_booking_outside_hours(): void
    {
        foreach (['08:00', '22:00'] as $time) {
            $response = $this->post(route('booking.store'), $this->validBookingPayload([
                'booking_time' => $time,
            ]));

            $response->assertSessionHasErrors('booking_time');
        }

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_submit_booking_guests_invalid(): void
    {
        foreach ([0, 21] as $guests) {
            $response = $this->post(route('booking.store'), $this->validBookingPayload([
                'guests' => $guests,
            ]));

            $response->assertSessionHasErrors('guests');
        }

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_kasir_approve_booking(): void
    {
        $kasir = User::factory()->kasir()->create(['is_active' => true]);
        $table = RestaurantTable::factory()->create();
        $booking = Booking::factory()->create(['status' => 'pending']);

        $response = $this->actingAs($kasir)->post(route('kasir.booking.approve', $booking), [
            'table_id' => $table->id,
        ]);

        $response->assertSessionHas('success');

        $booking->refresh();

        $this->assertSame('confirmed', $booking->status);
        $this->assertEquals($kasir->id, $booking->handled_by);
        $this->assertNotNull($booking->handled_at);
        $this->assertEquals($table->id, $booking->table_id);
    }

    public function test_kasir_reject_booking(): void
    {
        $kasir = User::factory()->kasir()->create(['is_active' => true]);
        $booking = Booking::factory()->create(['status' => 'pending']);

        $response = $this->actingAs($kasir)->post(route('kasir.booking.reject', $booking), [
            'cancel_reason' => 'Meja sudah penuh pada jam tersebut.',
        ]);

        $response->assertSessionHas('success');

        $booking->refresh();

        $this->assertSame('cancelled', $booking->status);
        $this->assertEquals($kasir->id, $booking->handled_by);
        $this->assertNotNull($booking->handled_at);
        $this->assertSame('Meja sudah penuh pada jam tersebut.', $booking->cancel_reason);
    }

    public function test_kitchen_cannot_access_kasir_booking(): void
    {
        $kitchen = User::factory()->kitchen()->create(['is_active' => true]);

        $this->actingAs($kitchen)
            ->get(route('kasir.booking.index'))
            ->assertForbidden();
    }

    public function test_guest_redirected_to_login(): void
    {
        $this->get(route('kasir.booking.index'))
            ->assertRedirect('/login');
    }

    public function test_booking_status_page_shows_detail(): void
    {
        $booking = Booking::factory()->create([
            'name' => 'Siti Aminah',
            'status' => 'pending',
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '10:30',
            'guests' => 3,
        ]);

        $response = $this->get(route('booking.show', ['code' => $booking->code]));

        $response->assertOk();
        $response->assertSee($booking->code);
        $response->assertSee('Siti Aminah');
        $response->assertSee(Carbon::parse($booking->booking_date)->format('d/m/Y'));
        $response->assertSee('10:30');
        $response->assertSee('3 orang');
        $response->assertSee('Menunggu Persetujuan');
    }

    private function validBookingPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'email' => 'budi@example.com',
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '10:00',
            'guests' => 2,
            'notes' => 'Meja dekat jendela.',
        ], $overrides);
    }
}
