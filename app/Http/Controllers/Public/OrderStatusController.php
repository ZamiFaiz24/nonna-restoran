<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RestaurantTable;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class OrderStatusController extends Controller
{
    /**
     * Show the public status page for the given order number.
     */
    public function show(string $number): View
    {
        $order = Order::query()
            ->where('number', $number)
            ->firstOrFail();

        $items = OrderItem::query()
            ->where('order_id', $order->id)
            ->orderBy('id')
            ->get();

        $table = RestaurantTable::query()->find($order->table_id);

        $tableSession = $order->tableSession()->with('bill')->first();
        $bill = $tableSession?->bill;

        return view('pages.order-status', compact('order', 'items', 'table', 'tableSession', 'bill'));
    }

    /**
     * Return the current order status for client-side polling.
     */
    public function status(string $number): JsonResponse
    {
        $order = Order::query()
            ->where('number', $number)
            ->firstOrFail();

        return response()->json([
            'status' => $order->status,
            'payment_status' => $order->payment_status,
        ]);
    }
}
