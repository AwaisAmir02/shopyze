<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Order;
use App\Services\Inventory\LowStock;
use App\Services\Reports\SalesReport;
use App\Support\SetupGuide;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Display the store owner/staff dashboard: sales of the chosen days, and
     * what is waiting now whatever the days are.
     */
    public function index(Request $request, SetupGuide $guide)
    {
        return view('client.dashboard', [
            'setupSteps' => auth('client')->user()->isOwner() ? $guide->steps(app('tenant')) : null,
            'report' => SalesReport::fromInput($request->query('range'), $request->query('from'), $request->query('to')),
            // Models are globally scoped to current tenant via TenantScope/BelongsToTenant trait
            'stats' => [
                'total_products' => Product::count(),
                'awaiting_payment' => Order::where('payment_status', 'pending')->where('status', '!=', 'cancelled')->inStoreCurrency()->sum(DB::raw(Order::STORE_MONEY_SQL)),
                'pending_orders' => Order::where('status', 'pending')->count(),
            ],
            'lowStock' => auth('client')->user()->mayUse('products') ? LowStock::of(app('tenant')->id, 8) : collect(),
            'recentOrders' => Order::with('customer')->orderBy('created_at', 'desc')->limit(5)->get(),
        ]);
    }
}
