<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $activeStatus = (string) $request->query('status', 'all');
        $allowedStatuses = ['all', 'pending', 'confirmed', 'preparing', 'ready', 'completed'];

        if (! in_array($activeStatus, $allowedStatuses, true)) {
            $activeStatus = 'all';
        }

        $search = trim((string) $request->query('q', ''));

        $allOrders = Order::query()
            ->with(['items', 'table', 'tableSession.bill'])
            ->whereIn('status', ['pending', 'confirmed', 'preparing', 'ready', 'completed'])
            ->orderByRaw("case status when 'pending' then 0 when 'confirmed' then 1 when 'preparing' then 2 when 'ready' then 3 else 4 end")
            ->orderByDesc('created_at')
            ->get();

        $orders = $allOrders
            ->when(
                $activeStatus !== 'all',
                fn ($collection) => $collection->where('status', $activeStatus)
            )
            ->when(
                $search !== '',
                function ($collection) use ($search) {
                    $needle = mb_strtolower($search);

                    return $collection->filter(function (Order $order) use ($needle): bool {
                        return str_contains(mb_strtolower($order->number), $needle)
                            || str_contains(mb_strtolower((string) $order->customer_name), $needle)
                            || str_contains(mb_strtolower((string) $order->table?->number), $needle);
                    });
                }
            )
            ->values();

        $filterCounts = [
            'all' => $allOrders->count(),
            'pending' => $allOrders->where('status', 'pending')->count(),
            'confirmed' => $allOrders->where('status', 'confirmed')->count(),
            'preparing' => $allOrders->where('status', 'preparing')->count(),
            'ready' => $allOrders->where('status', 'ready')->count(),
            'completed' => $allOrders->where('status', 'completed')->count(),
        ];

        $stats = [
            'pending' => $filterCounts['pending'],
            'active' => $allOrders->whereIn('status', ['confirmed', 'preparing'])->count(),
            'ready' => $filterCounts['ready'],
            'unpaid' => $allOrders
                ->filter(fn (Order $order): bool => $order->payment_status !== 'paid' && $order->status !== 'completed')
                ->count(),
        ];

        return view('kasir.index', compact(
            'orders',
            'allOrders',
            'stats',
            'filterCounts',
            'activeStatus',
            'search',
        ));
    }

    public function confirm(Request $request, Order $order): RedirectResponse
    {
        if (! $order->isPending()) {
            return back()->with('error', 'Pesanan tidak dapat dikonfirmasi.');
        }

        $order->update([
            'status' => 'confirmed',
            'confirmed_by' => auth()->id(),
            'confirmed_at' => now(),
        ]);

        return back()->with('success', 'Pesanan berhasil dikonfirmasi.');
    }

    public function pay(Request $request, Order $order): RedirectResponse
    {
        if ($order->table_session_id !== null) {
            return back()->with('error', 'Pembayaran per order tidak tersedia. Gunakan tagihan meja.');
        }

        if (! $order->canBePaid()) {
            return back()->with('error', 'Pesanan tidak dapat dibayar.');
        }

        DB::transaction(function () use ($order): void {
            $order->update(['payment_status' => 'paid']);

            Payment::query()->create([
                'order_id' => $order->id,
                'method' => 'cash',
                'amount' => $order->total,
                'status' => 'paid',
                'received_by' => auth()->id(),
                'paid_at' => now(),
            ]);
        });

        return back()->with('success', 'Pembayaran berhasil dicatat.');
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        if (
            $order->table_session_id !== null
            && $order->bills()->whereIn('status', ['requested', 'paid'])->exists()
        ) {
            return back()->with('error', 'Pesanan sudah masuk tagihan meja dan tidak dapat dibatalkan.');
        }

        if (! $order->canBeCancelled()) {
            return back()->with('error', 'Pesanan tidak dapat dibatalkan.');
        }

        $validated = $request->validate([
            'cancel_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $order->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancel_reason' => $validated['cancel_reason'] ?? null,
        ]);

        return back()->with('success', 'Pesanan berhasil dibatalkan.');
    }

    public function complete(Request $request, Order $order): RedirectResponse
    {
        if ($order->table_session_id !== null) {
            return back()->with('error', 'Pesanan sesi meja diselesaikan lewat tombol Tutup Meja pada tagihan.');
        }

        if (! $order->canBeCompleted()) {
            return back()->with('error', 'Pesanan hanya dapat diselesaikan jika sudah siap dan lunas.');
        }

        $order->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        return back()->with('success', 'Pesanan berhasil diselesaikan.');
    }
}
