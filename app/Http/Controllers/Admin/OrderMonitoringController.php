<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ResolvesDateRange;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderMonitoringController extends Controller
{
    use ResolvesDateRange;

    private const PERIOD_OPTIONS = [
        'today' => 'Hari Ini',
        '7d' => '7 Hari',
        'month' => 'Bulan Ini',
        'last_month' => 'Bulan Lalu',
    ];

    /**
     * Show a read-only order history for admin monitoring.
     */
    public function index(Request $request): View
    {
        [$from, $to, $period] = $this->resolveDateRange($request);

        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'confirmed', 'preparing', 'ready', 'completed', 'cancelled'])],
            'payment_status' => ['nullable', Rule::in(['unpaid', 'paid', 'refunded'])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $rangeQuery = Order::query()->whereBetween('created_at', [$from, $to]);

        $stats = [
            'total' => (clone $rangeQuery)->count(),
            'active' => (clone $rangeQuery)
                ->whereIn('status', ['pending', 'confirmed', 'preparing', 'ready'])
                ->count(),
            'completed' => (clone $rangeQuery)->where('status', 'completed')->count(),
            'cancelled' => (clone $rangeQuery)->where('status', 'cancelled')->count(),
        ];

        $orders = $rangeQuery
            ->when(
                ! empty($validated['status']),
                fn (Builder $query): Builder => $query->where('status', $validated['status'])
            )
            ->when(
                ! empty($validated['payment_status']),
                fn (Builder $query): Builder => $query->where('payment_status', $validated['payment_status'])
            )
            ->when(
                ! empty($validated['search']),
                function (Builder $query) use ($validated): Builder {
                    $search = $validated['search'];

                    return $query->where(function (Builder $query) use ($search): Builder {
                        return $query
                            ->where('number', 'like', '%'.$search.'%')
                            ->orWhere('customer_name', 'like', '%'.$search.'%');
                    });
                }
            )
            ->with(['table', 'items'])
            ->latest('created_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'stats' => $stats,
            'from' => $from,
            'to' => $to,
            'period' => $period,
            'periodOptions' => self::PERIOD_OPTIONS,
            'validated' => $validated,
        ]);
    }

    /**
     * Show a read-only order detail for admin monitoring.
     */
    public function show(Order $order): View
    {
        $order->load([
            'table',
            'items',
            'payments.receivedBy',
            'confirmedBy',
            'tableSession.bill.payments.receivedBy',
        ]);

        return view('admin.orders.show', compact('order'));
    }
}
