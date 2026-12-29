<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\Plan;
use App\Models\ActivityLog;
use App\Models\SubscriptionInvoice;
use App\Support\Currency;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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
     * Update the subscription details (extends date or updates status), and
     * record what the store paid for it, if anything.
     */
    public function update(Request $request, Subscription $subscription)
    {
        $request->validate([
            'plan_id' => 'required|exists:plans,id',
            'status' => 'required|in:active,expired,suspended',
            'ends_at' => 'required|date',
            'is_trial' => 'required|boolean',
            'paid_amount' => ['nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999.99', Rule::prohibitedIf($request->boolean('is_trial'))],
            'paid_currency' => ['required_with:paid_amount', Rule::in(Currency::codes())],
            'paid_reference' => 'nullable|string|max:255',
        ], ['paid_amount.prohibited' => 'A store that paid is not on a free trial: choose Paid plan.'], ['paid_amount' => 'amount received', 'paid_currency' => 'currency', 'paid_reference' => 'reference']);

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

        $message = 'Subscription updated successfully.';
        if ($request->filled('paid_amount')) {
            $invoice = $this->recordPayment($request, $subscription);
            $message .= $invoice->wasRecentlyCreated
                ? " The payment of {$invoice->formattedAmount()} is on the Invoices screen."
                : " The payment of {$invoice->formattedAmount()} was recorded a moment ago and is not counted twice.";
        }

        return redirect()->route('admin.subscriptions.index')->with('success', $message);
    }

    /** The same payment again within two minutes is a second click on Save. */
    private function recordPayment(Request $request, Subscription $subscription): SubscriptionInvoice
    {
        return DB::transaction(function () use ($request, $subscription) {
            Subscription::lockForUpdate()->findOrFail($subscription->id);
            $payment = [
                'amount' => $request->paid_amount,
                'currency' => $request->paid_currency,
                'gateway' => SubscriptionInvoice::GATEWAY_MANUAL,
                'transaction_id' => $request->paid_reference,
                'status' => 'paid',
            ];
            $invoice = $subscription->invoices()->where($payment)->where('created_at', '>=', now()->subMinutes(2))->first();
            if (! $invoice) {
                $invoice = $subscription->invoices()->create($payment + ['paid_at' => now()]);
                ActivityLog::log('invoice.recorded', "Recorded a payment of {$invoice->formattedAmount()} for the plan of \"{$subscription->tenant?->name}\"", $invoice, null, $subscription->tenant_id);
            }

            return $invoice;
        });
    }
}
