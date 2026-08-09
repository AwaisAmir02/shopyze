<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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
}
