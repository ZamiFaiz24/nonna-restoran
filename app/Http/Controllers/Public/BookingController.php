<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    /**
     * Show the public booking form.
     */
    public function create(): View
    {
        return view('pages.booking');
    }

    /**
     * Store a new booking request.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'booking_time' => ['required', 'date_format:H:i', 'after_or_equal:09:00', 'before_or_equal:21:00'],
            'guests' => ['required', 'integer', 'between:1,20'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $booking = Booking::create([
            'code' => $this->generateCode(),
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'booking_date' => $validated['booking_date'],
            'booking_time' => $validated['booking_time'],
            'guests' => $validated['guests'],
            'table_id' => $request->session()->get('table_id'),
            'status' => 'pending',
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('booking.show', ['code' => $booking->code])
            ->with('success', 'Booking berhasil dikirim. Kode booking Anda: '.$booking->code);
    }

    /**
     * Generate the next booking code for today.
     */
    private function generateCode(): string
    {
        $prefix = 'BK-'.now()->format('ymd').'-';

        $lastCode = Booking::query()
            ->where('code', 'like', $prefix.'%')
            ->max('code');

        $sequence = $lastCode === null
            ? 1
            : ((int) substr($lastCode, -3)) + 1;

        return $prefix.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
    }
}
