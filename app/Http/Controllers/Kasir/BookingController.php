<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\RestaurantTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    /**
     * Show pending bookings.
     */
    public function index(): View
    {
        $bookings = Booking::query()
            ->with('table')
            ->where('status', 'pending')
            ->orderBy('booking_date')
            ->orderBy('booking_time')
            ->get();

        $tables = RestaurantTable::query()
            ->orderBy('number')
            ->get();

        return view('kasir.booking.index', [
            'bookings' => $bookings,
            'tables' => $tables,
        ]);
    }

    /**
     * Approve a pending booking and optionally assign a table.
     */
    public function approve(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->status !== 'pending') {
            return back()->with('error', 'Booking ini sudah diproses.');
        }

        $validated = $request->validate([
            'table_id' => ['nullable', 'exists:restaurant_tables,id'],
        ]);

        $booking->update([
            'status' => 'confirmed',
            'handled_by' => auth()->id(),
            'handled_at' => now(),
            'table_id' => $validated['table_id'] ?? null,
        ]);

        return back()->with('success', "Booking {$booking->code} berhasil disetujui.");
    }

    /**
     * Reject a pending booking.
     */
    public function reject(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->status !== 'pending') {
            return back()->with('error', 'Booking ini sudah diproses.');
        }

        $validated = $request->validate([
            'cancel_reason' => ['required', 'string', 'max:255'],
        ]);

        $booking->update([
            'status' => 'cancelled',
            'handled_by' => auth()->id(),
            'handled_at' => now(),
            'cancel_reason' => $validated['cancel_reason'],
        ]);

        return back()->with('success', "Booking {$booking->code} telah ditolak.");
    }
}
