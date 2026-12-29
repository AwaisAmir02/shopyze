<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\Plan;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    /**
     * Display a listing of active/expired subscriptions.
     */
    public function index()
    {
        $subscriptions = Subscription::with(['tenant', 'plan'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('admin.subscriptions.index', compact('subscriptions'));
    }

    /**
     * Show form for editing a subscription.
     */
    public function edit(Subscription $subscription)
    {
        $plans = Plan::all();
        return view('admin.subscriptions.edit', compact('subscription', 'plans'));
    }

    /**
     * Update the subscription details (extends date or updates status).
     */
    public function update(Request $request, Subscription $subscription)
    {
        $request->validate([
            'plan_id' => 'required|exists:plans,id',
            'status' => 'required|in:active,expired,suspended',
            'ends_at' => 'required|date',
            'is_trial' => 'required|boolean',
        ]);

        $subscription->update([
            'plan_id' => $request->plan_id,
            'status' => $request->status,
            'ends_at' => $request->ends_at,
            'is_trial' => $request->boolean('is_trial'),
        ]);

        // Keep tenant status in sync with subscription status
        $tenant = $subscription->tenant;
        if ($tenant) {
            $tenant->update([
                'status' => $request->status === 'active' ? 'active' : ($request->status === 'suspended' ? 'suspended' : 'expired'),
                'plan_id' => $request->plan_id,
            ]);

            app()->instance('tenant', $tenant);
            ActivityLog::log('subscription.updated', "Updated subscription for \"{$tenant->name}\" (plan/status/renewal date)", $subscription);
            app()->forgetInstance('tenant');
        }

        return redirect()->route('admin.subscriptions.index')->with('success', 'Subscription updated successfully.');
    }
}
