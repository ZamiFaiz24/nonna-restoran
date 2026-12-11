<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\RestaurantTable;
use Illuminate\View\View;

class BookingStatusController extends Controller
{
    /**
     * Show the public status page for a booking.
     */
    public function show(string $code): View
    {
        $booking = Booking::query()
            ->where('code', $code)
            ->firstOrFail();

        $table = $booking->table_id === null
            ? null
            : RestaurantTable::query()->find($booking->table_id);

        return view('pages.booking-show', [
            'booking' => $booking,
            'table' => $table,
        ]);
    }
}
