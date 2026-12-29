<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SubscriptionInvoice;

class InvoiceController extends Controller
{
    /**
     * Display a listing of subscription invoices.
     */
    public function index()
    {
        $invoices = SubscriptionInvoice::with(['subscription.tenant', 'subscription.plan'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('admin.invoices.index', compact('invoices'));
    }

    /** A payment recorded by mistake: it stays on the list, but is no longer revenue. */
    public function cancel(SubscriptionInvoice $invoice)
    {
        if (! $invoice->isCancellable()) {
            return redirect()->route('admin.invoices.index')->with('error', 'Only a payment recorded by hand can be cancelled.');
        }

        $invoice->update(['status' => 'cancelled']);
        $tenant = $invoice->subscription->tenant;
        ActivityLog::log('invoice.cancelled', "Cancelled the recorded payment of {$invoice->formattedAmount()} for \"{$tenant->name}\"", $invoice, null, $tenant->id);

        return redirect()->route('admin.invoices.index')->with('success', "The payment of {$invoice->formattedAmount()} no longer counts. The store's plan and expiry date were not changed.");
    }
}
