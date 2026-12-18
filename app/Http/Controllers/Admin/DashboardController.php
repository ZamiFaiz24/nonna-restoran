<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Order;
use App\Models\Payment;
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

        return view('admin.dashboard', compact('stats'));
    }
}
