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
    public function index(): View
    {
        $orders = Order::query()
            ->with(['items', 'table'])
            ->whereIn('status', ['pending', 'confirmed', 'ready', 'completed'])
            ->orderByDesc('created_at')
            ->get();

        return view('kasir.index', compact('orders'));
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
            ]);
        });

        return back()->with('success', 'Pembayaran berhasil dicatat.');
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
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
