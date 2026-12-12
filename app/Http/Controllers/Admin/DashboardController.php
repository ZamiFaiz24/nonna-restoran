<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Order;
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
            'total_revenue' => Order::query()->where('payment_status', 'paid')->sum('total'),
        ];

        return view('admin.dashboard', compact('stats'));
    }
}
