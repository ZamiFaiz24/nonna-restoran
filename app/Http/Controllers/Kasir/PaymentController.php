<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class PaymentController extends Controller
{
    /**
     * Show payment history for the selected period.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'method' => ['nullable', 'in:cash,card,qris,gateway'],
            'status' => ['nullable', 'in:pending,paid,failed,refunded'],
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

        $baseQuery = Payment::query()
            ->when($from !== null, fn (Builder $query): Builder => $query->where('created_at', '>=', $from))
            ->when($to !== null, fn (Builder $query): Builder => $query->where('created_at', '<=', $to))
            ->when(
                ! empty($validated['method']),
                fn (Builder $query): Builder => $query->where('method', $validated['method'])
            )
            ->when(
                ! empty($validated['status']),
                fn (Builder $query): Builder => $query->where('status', $validated['status'])
            )
            ->when(
                ! empty($validated['search']),
                fn (Builder $query): Builder => $query->where(function (Builder $searchQuery) use ($validated): void {
                    $searchQuery
                        ->whereHas(
                            'order',
                            fn (Builder $orderQuery): Builder => $orderQuery->where('number', 'like', '%'.$validated['search'].'%')
                        )
                        ->orWhereHas(
                            'bill.tableSession.table',
                            fn (Builder $tableQuery): Builder => $tableQuery->where('number', 'like', '%'.$validated['search'].'%')
                        );
                })
            );

        $stats = [
            'transactions' => (clone $baseQuery)->count(),
            'revenue' => (int) (clone $baseQuery)->where('status', 'paid')->sum('amount'),
            'cash' => (int) (clone $baseQuery)
                ->where('status', 'paid')
                ->where('method', 'cash')
                ->sum('amount'),
            'non_cash' => (int) (clone $baseQuery)
                ->where('status', 'paid')
                ->where('method', '!=', 'cash')
                ->sum('amount'),
        ];

        $payments = $baseQuery
            ->with(['order.table', 'bill.tableSession.table', 'receivedBy'])
            ->latest('created_at')
            ->latest('id')
            ->limit(200)
            ->get();

        return view('kasir.payments.index', [
            'payments' => $payments,
            'stats' => $stats,
            'from' => $from,
            'to' => $to,
            'method' => $validated['method'] ?? null,
            'status' => $validated['status'] ?? null,
            'search' => $validated['search'] ?? null,
        ]);
    }
}
