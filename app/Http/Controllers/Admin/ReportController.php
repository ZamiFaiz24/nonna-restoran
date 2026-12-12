<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Show sales and payment reports for the selected date range.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $from = isset($validated['from'])
            ? Carbon::parse($validated['from'])->startOfDay()
            : now()->startOfMonth();

        $to = isset($validated['to'])
            ? Carbon::parse($validated['to'])->endOfDay()
            : now()->endOfDay();

        if ($from->greaterThan($to)) {
            $start = $to->copy()->startOfDay();
            $end = $from->copy()->endOfDay();

            $from = $start;
            $to = $end;
        }

        $orders = Order::query()
            ->whereBetween('created_at', [$from, $to])
            ->get();

        $paidOrders = $orders->where('payment_status', 'paid');
        $revenue = (int) $paidOrders->sum('total');
        $paidCount = $paidOrders->count();

        $stats = [
            'orders' => $orders->count(),
            'paid' => $paidCount,
            'revenue' => $revenue,
            'average' => $paidCount > 0 ? (int) round($revenue / $paidCount) : 0,
            'cancelled' => $orders->where('status', 'cancelled')->count(),
        ];

        $daily = $orders
            ->groupBy(fn (Order $order): string => $order->created_at->format('Y-m-d'))
            ->map(function ($dayOrders, string $date): array {
                return [
                    'date' => Carbon::parse($date),
                    'orders' => $dayOrders->count(),
                    'paid' => $dayOrders->where('payment_status', 'paid')->count(),
                    'revenue' => (int) $dayOrders->where('payment_status', 'paid')->sum('total'),
                ];
            })
            ->sortKeysDesc()
            ->values();

        $paymentBreakdown = Payment::query()
            ->where('status', 'paid')
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('method, COUNT(*) as transactions, COALESCE(SUM(amount), 0) as total')
            ->groupBy('method')
            ->orderByDesc('total')
            ->get();

        $recentPayments = Payment::query()
            ->with(['order.table', 'receivedBy'])
            ->where('status', 'paid')
            ->whereBetween('created_at', [$from, $to])
            ->latest('created_at')
            ->limit(10)
            ->get();

        return view('admin.reports.index', [
            'from' => $from,
            'to' => $to,
            'stats' => $stats,
            'daily' => $daily,
            'paymentBreakdown' => $paymentBreakdown,
            'recentPayments' => $recentPayments,
        ]);
    }
}
