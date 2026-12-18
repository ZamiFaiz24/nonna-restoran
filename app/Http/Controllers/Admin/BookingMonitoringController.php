<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ResolvesDateRange;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookingMonitoringController extends Controller
{
    use ResolvesDateRange;

    private const PERIOD_OPTIONS = [
        'today' => 'Hari Ini',
        'next7' => '7 Hari ke Depan',
        'month' => 'Bulan Ini',
        'last_month' => 'Bulan Lalu',
    ];

    /**
     * Show a read-only booking history for admin monitoring.
     */
    public function index(Request $request): View
    {
        [$from, $to, $period] = $this->resolveDateRange($request);

        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'confirmed', 'cancelled', 'completed'])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $rangeQuery = Booking::query()
            ->whereBetween('booking_date', [$from->toDateString(), $to->toDateString()]);

        $stats = [
            'total' => (clone $rangeQuery)->count(),
            'pending' => (clone $rangeQuery)->where('status', 'pending')->count(),
            'confirmed' => (clone $rangeQuery)->where('status', 'confirmed')->count(),
            'cancelled' => (clone $rangeQuery)->where('status', 'cancelled')->count(),
        ];

        $bookings = $rangeQuery
            ->when(
                ! empty($validated['status']),
                fn (Builder $query): Builder => $query->where('status', $validated['status'])
            )
            ->when(
                ! empty($validated['search']),
                function (Builder $query) use ($validated): Builder {
                    $search = $validated['search'];

                    return $query->where(function (Builder $query) use ($search): Builder {
                        return $query
                            ->where('code', 'like', '%'.$search.'%')
                            ->orWhere('name', 'like', '%'.$search.'%')
                            ->orWhere('phone', 'like', '%'.$search.'%');
                    });
                }
            )
            ->with(['table', 'handledBy'])
            ->orderBy('booking_date')
            ->orderBy('booking_time')
            ->paginate(15)
            ->withQueryString();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'stats' => $stats,
            'from' => $from,
            'to' => $to,
            'period' => $period,
            'periodOptions' => self::PERIOD_OPTIONS,
            'validated' => $validated,
        ]);
    }

    /**
     * Show a read-only booking detail for admin monitoring.
     */
    public function show(Booking $booking): View
    {
        $booking->load(['table', 'handledBy']);

        return view('admin.bookings.show', compact('booking'));
    }
}
