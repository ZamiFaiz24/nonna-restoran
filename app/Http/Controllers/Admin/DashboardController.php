<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Booking;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RestaurantTable;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the admin dashboard with order statistics.
     */
    public function index(): View
    {
        $stats = [
            'total_orders' => Order::query()->count(),
            'pending_orders' => Order::query()->where('status', 'pending')->count(),
            'active_orders' => Order::query()
                ->whereIn('status', ['pending', 'confirmed', 'preparing', 'ready'])
                ->count(),
            'pending_bookings' => Booking::query()->where('status', 'pending')->count(),
            'paid_orders' => Order::query()->where('payment_status', 'paid')->count(),
            'total_revenue' => Payment::query()->where('status', 'paid')->sum('amount'),
        ];

        $kitchenQueue = Order::query()
            ->with(['table:id,number', 'items:id,order_id,quantity'])
            ->whereIn('status', ['confirmed', 'preparing'])
            ->orderBy('created_at')
            ->limit(10)
            ->get(['id', 'number', 'table_id', 'status', 'created_at']);

        $openBills = Bill::query()
            ->with(['tableSession:id,restaurant_table_id', 'tableSession.table:id,number'])
            ->where('status', 'requested')
            ->orderBy('requested_at')
            ->limit(10)
            ->get(['id', 'table_session_id', 'status', 'total', 'requested_at']);

        $kitchenCount = Order::query()
            ->whereIn('status', ['confirmed', 'preparing'])
            ->count();

        $openBillCount = Bill::query()
            ->where('status', 'requested')
            ->count();

        $tableStatusCounts = RestaurantTable::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->whereIn('status', ['available', 'occupied'])
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $tablesAvailable = (int) ($tableStatusCounts['available'] ?? 0);
        $tablesOccupied = (int) ($tableStatusCounts['occupied'] ?? 0);
        $tables = RestaurantTable::query()
            ->orderBy('number')
            ->get(['id', 'number', 'status']);

        $todayStart = now()->startOfDay();
        $todayRevenue = Payment::query()
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$todayStart, $todayStart->copy()->endOfDay()])
            ->sum('amount');

        $recentOrders = Order::query()
            ->with('table:id,number')
            ->latest('created_at')
            ->limit(8)
            ->get(['id', 'number', 'table_id', 'customer_name', 'status', 'payment_status', 'total', 'created_at']);

        return view('admin.dashboard', compact(
            'stats',
            'kitchenQueue',
            'openBills',
            'kitchenCount',
            'openBillCount',
            'tables',
            'tablesAvailable',
            'tablesOccupied',
            'todayRevenue',
            'recentOrders'
        ));
    }
}
