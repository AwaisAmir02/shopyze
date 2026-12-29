<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Subscription;

class BillingController extends Controller
{
    /**
     * Show billing plans and payment status.
     */
    public function index()
    {
        $tenant = app('tenant');
        $subscription = Subscription::where('tenant_id', $tenant->id)->latest()->first();
        $isOperational = $tenant->isOperational();
        $isOwner = (bool) auth('client')->user()?->hasRole('Owner');

        return view('client.settings.billing', compact('tenant', 'subscription', 'isOperational', 'isOwner'));
    }
}
