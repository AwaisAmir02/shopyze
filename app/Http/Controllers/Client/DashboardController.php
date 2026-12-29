<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Order;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Display the store owner/staff dashboard.
     */
    public function index()
    {
        // Models are globally scoped to current tenant via TenantScope/BelongsToTenant trait
        $stats = [
            'total_products' => Product::count(),
            'total_orders' => Order::count(),
            'total_revenue' => Order::where('payment_status', 'paid')->sum('total'),
            'awaiting_payment' => Order::where('payment_status', 'pending')->where('status', '!=', 'cancelled')->sum('total'),
            'pending_orders' => Order::where('status', 'pending')->count(),
        ];

        $recentOrders = Order::orderBy('created_at', 'desc')->limit(5)->get();

        return view('client.dashboard', compact('stats', 'recentOrders'));
    }
}
