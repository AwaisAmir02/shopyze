<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Services\OrganizationBill;

class BillingController extends Controller
{
    /**
     * Show billing plans and payment status.
     */
    public function index()
    {
        $tenant = app('tenant');
        $subscription = Subscription::where('tenant_id', $tenant->id)->with('plan')->latest()->first();
        $isOperational = $tenant->isOperational();
        $isOwner = (bool) auth('client')->user()?->hasRole('Owner');

        // All stores of the owner on one page. Staff see only the store they are in.
        $bill = $isOwner && $tenant->organization ? new OrganizationBill($tenant->organization) : null;
        $invoices = $bill ? $bill->invoices() : SubscriptionInvoice::whereHas('subscription', fn ($query) => $query->where('tenant_id', $tenant->id))->latest()->get();

        return view('client.settings.billing', compact('tenant', 'subscription', 'isOperational', 'isOwner', 'bill', 'invoices'));
    }
}
