<?php

namespace App\Http\Controllers\Kitchen;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class HistoryController extends Controller
{
    /**
     * Show orders that have finished the kitchen workflow.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $from = isset($validated['from']) ? Carbon::parse($validated['from'])->startOfDay() : null;
        $to = isset($validated['to']) ? Carbon::parse($validated['to'])->endOfDay() : null;

        if ($from !== null && $to !== null && $from->greaterThan($to)) {
            $start = $to->copy()->startOfDay();
            $end = $from->copy()->endOfDay();

            $from = $start;
            $to = $end;
        }

        $query = Order::query()
            ->with([
                'items' => fn ($query) => $query->orderBy('id'),
                'table',
            ])
            ->whereIn('status', ['ready', 'completed'])
            ->when(
                $from !== null,
                fn (Builder $query): Builder => $query->whereRaw('COALESCE(completed_at, updated_at) >= ?', [$from])
            )
            ->when(
                $to !== null,
                fn (Builder $query): Builder => $query->whereRaw('COALESCE(completed_at, updated_at) <= ?', [$to])
            )
            ->when(
                ! empty($validated['search']),
                function (Builder $query) use ($validated): Builder {
                    $needle = '%'.$validated['search'].'%';

                    return $query->where(function (Builder $query) use ($needle): void {
                        $query->where('number', 'like', $needle)
                            ->orWhere('customer_name', 'like', $needle)
                            ->orWhereHas(
                                'table',
                                fn (Builder $query): Builder => $query->where('number', 'like', $needle)
                            );
                    });
                }
            );

        $stats = [
            'ready' => (clone $query)->where('status', 'ready')->count(),
            'completed' => (clone $query)->where('status', 'completed')->count(),
            'items' => (int) OrderItem::query()
                ->whereIn('order_id', (clone $query)->select('id'))
                ->sum('quantity'),
        ];

        $orders = $query
            ->orderByRaw('COALESCE(completed_at, updated_at) DESC')
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        return view('kitchen.history.index', [
            'orders' => $orders,
            'stats' => $stats,
            'from' => $from,
            'to' => $to,
            'search' => $validated['search'] ?? null,
        ]);
    }
}
