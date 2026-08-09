<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;

class BillingController extends Controller
{
    /**
     * Show billing plans and payment status.
     */
    public function index()
    {
        $tenant = app('tenant');
        $subscription = $tenant->subscription; // assuming relationship is loaded
        if (!$subscription) {
            // Find manually if no relationship
            $subscription = Subscription::where('tenant_id', $tenant->id)->latest()->first();
        }

        return view('client.settings.billing', compact('tenant', 'subscription'));
    }

    /**
     * Renew subscription.
     */
    public function pay(Request $request)
    {
        $tenant = app('tenant');
        $subscription = Subscription::where('tenant_id', $tenant->id)->latest()->first();

        if ($subscription) {
            // Extend subscription by 1 month from now (or previous end date if in future)
            $start = $subscription->ends_at > now() ? $subscription->ends_at : now();
            $subscription->update([
                'status' => 'active',
                'ends_at' => $start->addMonth(),
            ]);

            // Create subscription invoice
            SubscriptionInvoice::create([
                'subscription_id' => $subscription->id,
                'amount' => $subscription->plan->price,
                'gateway' => 'stripe',
                'transaction_id' => 'ch_renew_' . uniqid(),
                'status' => 'paid',
                'paid_at' => now(),
            ]);
        }

        // Set tenant status to active
        $tenant->update(['status' => 'active']);

        return redirect()->route('client.dashboard')->with('success', 'Subscription renewed successfully! Store is now active.');
    }
}
