<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Customer;

/**
 * No more marketing emails. The signed link in the email opens a page with a
 * button, because mail programs open links on their own to check them; the
 * POST is that button, or the mail program's own (RFC 8058).
 */
class UnsubscribeController extends Controller
{
    public function show(string $customer)
    {
        return view('storefront.unsubscribe', ['customer' => Customer::findOrFail($customer), 'url' => request()->fullUrl()]);
    }

    public function store(string $customer)
    {
        $customer = Customer::findOrFail($customer);
        $customer->unsubscribed_at ?? $customer->forceFill(['unsubscribed_at' => now()])->save();

        return view('storefront.unsubscribe', ['customer' => $customer, 'url' => null]);
    }
}
