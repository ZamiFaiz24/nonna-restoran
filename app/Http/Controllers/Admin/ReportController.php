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

        $payments = Payment::query()
            ->where('status', 'paid')
            ->whereBetween('created_at', [$from, $to])
            ->get();

        $revenue = (int) $payments->sum('amount');
        $paidCount = $payments->count();

        $stats = [
            'orders' => $orders->count(),
            'paid' => $paidCount,
            'revenue' => $revenue,
            'average' => $paidCount > 0 ? (int) round($revenue / $paidCount) : 0,
            'cancelled' => $orders->where('status', 'cancelled')->count(),
        ];

        $groupKey = function (Order|Payment $model) use ($group): string {
            return match ($group) {
                'weekly' => $model->created_at->copy()->startOfWeek()->toDateString(),
                'monthly' => $model->created_at->copy()->startOfMonth()->toDateString(),
                default => $model->created_at->toDateString(),
            };
        };

        $periodKeys = $orders
            ->map($groupKey)
            ->merge($payments->map($groupKey))
            ->unique()
            ->sortDesc()
            ->values();

        $daily = $periodKeys
            ->map(function (string $date) use ($group, $groupKey, $orders, $payments): array {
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

                $dayOrders = $orders->filter(fn (Order $order): bool => $groupKey($order) === $date);
                $dayPayments = $payments->filter(fn (Payment $payment): bool => $groupKey($payment) === $date);

                return [
                    'date' => $periodStart,
                    'label' => $label,
                    'sub' => $sub,
                    'orders' => $dayOrders->count(),
                    'paid' => $dayPayments->count(),
                    'revenue' => (int) $dayPayments->sum('amount'),
                ];
            })
            ->values();

        $paymentBreakdown = Payment::query()
            ->where('status', 'paid')
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('method, COUNT(*) as transactions, COALESCE(SUM(amount), 0) as total')
            ->groupBy('method')
            ->orderByDesc('total')
            ->get();

        $recentPayments = Payment::query()
            ->with(['order.table', 'bill.tableSession.table', 'receivedBy'])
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
