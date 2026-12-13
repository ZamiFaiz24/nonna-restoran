<?php

namespace App\Http\Controllers\Kitchen;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(): View
    {
        $orders = Order::query()
            ->with([
                'items' => fn ($query) => $query->orderBy('id'),
                'table',
            ])
            ->whereIn('status', ['confirmed', 'preparing'])
            ->orderBy('confirmed_at')
            ->orderBy('id')
            ->get();

        $stats = [
            'confirmed' => $orders->where('status', 'confirmed')->count(),
            'preparing' => $orders->where('status', 'preparing')->count(),
            'pending_items' => $orders->sum(
                fn (Order $order): int => $order->items->where('status', '!=', 'ready')->count()
            ),
        ];

        return view('kitchen.index', compact('orders', 'stats'));
    }

    public function start(Request $request, Order $order): RedirectResponse
    {
        if ($order->status !== 'confirmed') {
            return back()->with('error', 'Pesanan tidak dapat diproses.');
        }

        $order->update(['status' => 'preparing']);

        return back()->with('success', 'Pesanan mulai diproses.');
    }

    public function markItemReady(Request $request, Order $order, OrderItem $item): RedirectResponse
    {
        if ($item->order_id !== $order->id) {
            abort(404);
        }

        if ($order->status !== 'preparing') {
            return back()->with('error', 'Pesanan belum diproses.');
        }

        if ($item->status === 'pending') {
            $item->update(['status' => 'ready']);
        }

        if (! $order->items()->where('status', '!=', 'ready')->exists()) {
            $order->update(['status' => 'ready']);
        }

        return back()->with('success', 'Item ditandai siap.');
    }

    public function markOrderReady(Request $request, Order $order): RedirectResponse
    {
        if ($order->status !== 'preparing') {
            return back()->with('error', 'Pesanan belum diproses.');
        }

        $allItemsReady = ! $order->items()->where('status', '!=', 'ready')->exists();

        if (! $allItemsReady) {
            return back()->with('error', 'Masih ada item yang belum siap.');
        }

        $order->update(['status' => 'ready']);

        return back()->with('success', 'Pesanan ditandai siap.');
    }
}
