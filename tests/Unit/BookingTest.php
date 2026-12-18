<?php

namespace Tests\Unit;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_code_format(): void
    {
        $booking = Booking::factory()->create();

        $this->assertMatchesRegularExpression('/^BK-\d{6}-\d{3}$/', $booking->code);
    }

    public function test_booking_transition_pending_to_confirmed(): void
    {
        $kasir = User::factory()->kasir()->create(['is_active' => true]);
        $booking = Booking::factory()->create(['status' => 'pending']);

        $this->actingAs($kasir)->post(route('kasir.booking.approve', $booking));

        $this->assertSame('confirmed', $booking->fresh()->status);
    }

    public function test_booking_transition_pending_to_cancelled(): void
    {
        $kasir = User::factory()->kasir()->create(['is_active' => true]);
        $booking = Booking::factory()->create(['status' => 'pending']);

        $this->actingAs($kasir)->post(route('kasir.booking.reject', $booking), [
            'cancel_reason' => 'Meja tidak tersedia.',
        ]);

        $this->assertSame('cancelled', $booking->fresh()->status);
    }

    public function test_booking_invalid_transition_confirmed_to_pending(): void
    {
        $kasir = User::factory()->kasir()->create(['is_active' => true]);
        $booking = Booking::factory()->create(['status' => 'confirmed']);

        $response = $this->actingAs($kasir)->post(route('kasir.booking.approve', $booking));

        $response->assertSessionHas('error');
        $this->assertSame('confirmed', $booking->fresh()->status);
    }
}
