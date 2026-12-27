<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RestaurantTable;
use App\Models\TableSession;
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
        $canRequestBill = $this->canRequestBill($order, $tableSession, $bill);

        return view('pages.order-status', compact('order', 'items', 'table', 'tableSession', 'bill', 'canRequestBill'));
    }

    /**
     * Return the current order status for client-side polling.
     */
    public function status(string $number): JsonResponse
    {
        $order = Order::query()
            ->where('number', $number)
            ->firstOrFail();

        $tableSession = $order->tableSession()->with('bill')->first();
        $bill = $tableSession?->bill;

        return response()->json([
            'status' => $order->status,
            'payment_status' => $order->payment_status,
            'session_status' => $tableSession?->status,
            'can_request_bill' => $this->canRequestBill($order, $tableSession, $bill),
            'bill_url' => $bill
                ? route('bill.show', ['token' => $bill->access_token])
                : null,
        ]);
    }

    private function canRequestBill(Order $order, ?TableSession $session, ?Bill $bill): bool
    {
        if (! $session || ! $session->isOpen()) {
            return false;
        }

        if ($order->status === 'cancelled' || $bill !== null) {
            return false;
        }

        return ! $session->orders()
            ->whereNotIn('status', ['ready', 'completed', 'cancelled'])
            ->exists();
    }
}
