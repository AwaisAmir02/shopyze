<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductSubscription;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** What customers change about their own subscriptions, in their account. */
class AccountSubscriptionController extends Controller
{
    /** Leaves out the next order. */
    public function skip(Request $request, string $subscription)
    {
        $subscription = $this->find($subscription);
        // The date they saw: two clicks skip one order.
        if ($request->input('next_on') === $subscription->next_on->toDateString()) {
            $subscription->skip();
        }

        return $this->done("Skipped. Your next order of {$subscription->label()} is for {$subscription->next_on->format('M j, Y')}.");
    }

    public function pause(string $subscription)
    {
        $subscription = $this->find($subscription);
        $subscription->pause();

        return $this->done("Paused. You hear nothing about {$subscription->label()} until you resume it here.");
    }

    public function resume(string $subscription)
    {
        $subscription = $this->find($subscription);
        $subscription->resume();

        return $this->done("Resumed. Your next order of {$subscription->label()} is for {$subscription->next_on->format('M j, Y')}.");
    }

    public function rhythm(Request $request, string $subscription)
    {
        $subscription = $this->find($subscription);
        abort_unless($subscription->product->repeat_is_flexible, 403);
        $data = $request->validate(['repeat_months' => ['required', Rule::in(array_keys(Product::REPEATS))]]);
        $subscription->repeatEvery((int) $data['repeat_months']);

        return $this->done("Saved: {$subscription->label()}, " . lcfirst($subscription->rhythm()) . ". Your next order is for {$subscription->next_on->format('M j, Y')}.");
    }

    private function find(string $id): ProductSubscription
    {
        return ProductSubscription::active()->where('customer_id', auth('customer')->id())->with('product', 'variant', 'lastOrder')->findOrFail($id);
    }

    private function done(string $message)
    {
        return redirect()->to(route('storefront.account.index') . '#subscriptions')->with('success', $message);
    }
}
