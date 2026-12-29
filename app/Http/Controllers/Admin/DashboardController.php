<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\Plan;
use App\Models\Purchase;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;

class DashboardController extends Controller
{
    /**
     * Display the admin dashboard.
     */
    public function index()
    {
        $stats = [
            'total_tenants' => Tenant::count(),
            'active_tenants' => Tenant::where('status', 'active')->count(),
            'suspended_tenants' => Tenant::where('status', 'suspended')->count(),
            'total_plans' => Plan::count(),
            'active_subscriptions' => Subscription::where('status', 'active')->count(),
            'total_revenue' => $this->revenue(),
        ];

        $recentTenants = Tenant::with('plan')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentTenants'));
    }

    /**
     * What plans (invoiced in US dollars), themes and plugins earned. Currencies are never added up.
     *
     * @return array<string, float> by currency, dollars first
     */
    private function revenue(): array
    {
        $revenue = ['USD' => (float) SubscriptionInvoice::where('status', 'paid')->sum('amount')];
        $sold = Purchase::sold()->toBase()->groupBy('currency')->orderBy('currency')->selectRaw('currency, SUM(price_paid) as amount')->pluck('amount', 'currency');
        foreach ($sold as $currency => $amount) {
            $revenue[$currency] = ($revenue[$currency] ?? 0) + (float) $amount;
        }

        return $revenue;
    }
}
