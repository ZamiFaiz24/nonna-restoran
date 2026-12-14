<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Services\BillService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class BillController extends Controller
{
    public function index(Request $request): View
    {
        $activeStatus = (string) $request->query('status', 'all');

        if (! in_array($activeStatus, ['all', 'requested', 'paid'], true)) {
            $activeStatus = 'all';
        }

        $search = trim((string) $request->query('q', ''));

        $allBills = Bill::query()
            ->with([
                'tableSession.table',
                'tableSession.orders',
                'orders.items',
                'payments',
            ])
            ->whereIn('status', ['requested', 'paid'])
            ->whereHas('tableSession', fn ($query) => $query->whereNull('closed_at'))
            ->latest('requested_at')
            ->latest('id')
            ->get();

        $bills = $allBills
            ->when(
                $activeStatus !== 'all',
                fn ($collection) => $collection->where('status', $activeStatus)
            )
            ->when(
                $search !== '',
                function ($collection) use ($search) {
                    $needle = mb_strtolower($search);

                    return $collection->filter(function (Bill $bill) use ($needle): bool {
                        $table = $bill->tableSession?->table;

                        return str_contains(mb_strtolower((string) $table?->number), $needle)
                            || str_contains(mb_strtolower((string) $table?->name), $needle);
                    });
                }
            )
            ->values();

        $readyToClose = $allBills
            ->where('status', 'paid')
            ->filter(fn (Bill $bill): bool => $bill->tableSession?->orders
                ->whereNotIn('status', ['ready', 'completed', 'cancelled'])
                ->isEmpty() ?? false)
            ->count();

        $stats = [
            'requested' => $allBills->where('status', 'requested')->count(),
            'paid' => $allBills->where('status', 'paid')->count(),
            'ready_to_close' => $readyToClose,
            'outstanding' => (int) $allBills->where('status', 'requested')->sum('total'),
        ];

        $filterCounts = [
            'all' => $allBills->count(),
            'requested' => $stats['requested'],
            'paid' => $stats['paid'],
        ];

        return view('kasir.bills.index', compact(
            'bills',
            'allBills',
            'stats',
            'filterCounts',
            'activeStatus',
            'search',
        ));
    }

    public function show(Bill $bill): View
    {
        $bill->load([
            'tableSession.table',
            'orders.items',
            'payments.receivedBy',
        ]);

        $hasUnreadyOrders = $bill->tableSession?->orders()
            ->whereNotIn('status', ['ready', 'completed', 'cancelled'])
            ->exists() ?? false;

        return view('kasir.bills.show', [
            'bill' => $bill,
            'session' => $bill->tableSession,
            'hasUnreadyOrders' => $hasUnreadyOrders,
        ]);
    }

    public function pay(Request $request, Bill $bill, BillService $bills): RedirectResponse
    {
        $validated = $request->validate([
            'payments' => ['required', 'array', 'min:1'],
            'payments.*.method' => ['required', 'in:cash,card,qris'],
            'payments.*.amount' => ['required', 'integer', 'min:1'],
            'payments.*.tendered_amount' => ['nullable', 'integer', 'min:0'],
            'payments.*.reference' => ['nullable', 'string', 'max:64'],
        ]);

        try {
            $bills->pay($bill, $validated['payments'], $request->user());
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors())->withInput();
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Pembayaran tagihan berhasil dicatat.');
    }

    public function close(Request $request, Bill $bill, BillService $bills): RedirectResponse
    {
        try {
            $bills->close($bill, $request->user());
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $indexUrl = route('kasir.bills.index');
        $previous = url()->previous();
        $target = $previous === $indexUrl || str_starts_with($previous, $indexUrl.'?')
            ? $previous
            : $indexUrl;

        return redirect()->to($target)->with('success', 'Meja berhasil ditutup.');
    }
}
