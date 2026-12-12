<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ResolvesDateRange;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReportController extends Controller
{
    use ResolvesDateRange;

    private const GROUPS = [
        'daily' => 'Harian',
        'weekly' => 'Mingguan',
        'monthly' => 'Bulanan',
    ];

    private const PERIOD_OPTIONS = [
        'today' => 'Hari Ini',
        '7d' => '7 Hari',
        'month' => 'Bulan Ini',
        'last_month' => 'Bulan Lalu',
    ];

    /**
     * Show sales and payment reports for the selected date range.
     */
    public function index(Request $request): View
    {
        [$from, $to, $period] = $this->resolveDateRange($request);

        $validated = $request->validate([
            'group' => ['nullable', Rule::in(['daily', 'weekly', 'monthly'])],
        ]);

        $rangeDays = (int) $from->diffInDays($to) + 1;
        $defaultGroup = $rangeDays <= 31 ? 'daily' : ($rangeDays <= 92 ? 'weekly' : 'monthly');
        $group = $validated['group'] ?? $defaultGroup;
        $groupLabel = self::GROUPS[$group];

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
            ->groupBy(function (Order $order) use ($group): string {
                return match ($group) {
                    'weekly' => $order->created_at->copy()->startOfWeek()->toDateString(),
                    'monthly' => $order->created_at->copy()->startOfMonth()->toDateString(),
                    default => $order->created_at->toDateString(),
                };
            })
            ->map(function ($dayOrders, string $date) use ($group): array {
                $periodStart = Carbon::parse($date);
                $periodEnd = match ($group) {
                    'weekly' => $periodStart->copy()->endOfWeek(),
                    'monthly' => $periodStart->copy()->endOfMonth(),
                    default => $periodStart->copy()->endOfDay(),
                };

                $label = match ($group) {
                    'weekly' => 'Minggu '.$periodStart->format('d M Y'),
                    'monthly' => $periodStart->translatedFormat('F Y'),
                    default => $periodStart->format('d M Y'),
                };

                $sub = match ($group) {
                    'weekly' => $periodStart->format('d M').' – '.$periodEnd->format('d M Y'),
                    'monthly' => 'Rekap bulanan',
                    default => $periodStart->translatedFormat('l'),
                };

                return [
                    'date' => $periodStart,
                    'label' => $label,
                    'sub' => $sub,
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
            'period' => $period,
            'periodOptions' => self::PERIOD_OPTIONS,
            'group' => $group,
            'groups' => self::GROUPS,
            'groupLabel' => $groupLabel,
            'stats' => $stats,
            'daily' => $daily,
            'paymentBreakdown' => $paymentBreakdown,
            'recentPayments' => $recentPayments,
        ]);
    }
}
