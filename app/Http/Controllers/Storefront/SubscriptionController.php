<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\ProductSubscription;
use App\Services\Checkout\AbandonedCheckouts;

/** The links in the email for the next order of a subscription product. The token in them is the key. */
class SubscriptionController extends Controller
{
    /** Puts it into the bag, on top of what is there, and goes to checkout. */
    public function reorder(AbandonedCheckouts $abandoned, string $token)
    {
        $subscription = $this->find($token);
        $bag = $subscription->bag();
        if (! $bag) {
            return redirect()->route('storefront.catalog.index')->with('error', __('Sorry, :product is not available at the moment.', ['product' => $subscription->label()]));
        }
        session()->put('cart', $bag + session('cart', []));
        // Theirs, so that they needn't type it; they still see and send everything themselves.
        session()->put(AbandonedCheckouts::EMAIL, $subscription->customer->email);
        $abandoned->bagChanged();

        return redirect()->route('storefront.checkout.index');
    }

    /** A page with a button: mail programs open links by themselves. */
    public function confirmStop(string $token)
    {
        return view('storefront.stop-subscription', ['subscription' => $this->find($token)]);
    }

    public function stop(string $token)
    {
        $this->find($token)->cancel();

        return redirect()->route('storefront.subscription.stop', $token);
    }

    private function find(string $token): ProductSubscription
    {
        return ProductSubscription::with('product', 'variant', 'customer', 'lastOrder')->where('token', $token)->firstOrFail();
    }
}
