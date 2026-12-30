<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\Tenant;
use Illuminate\Support\Collection;

/**
 * What an owner pays for all their stores together. Every store keeps a
 * subscription and payments of its own; this only adds them up. A plan has a
 * price in dollars and may have one in rupees: the owner pays one of the two,
 * so the currencies are never added to each other.
 */
final class OrganizationBill
{
    /** @var Collection<int, Tenant> with plan and subscriptions, oldest first */
    public readonly Collection $stores;

    public function __construct(public readonly Organization $organization)
    {
        $this->stores = $organization->tenants()->with('plan', 'subscriptions.plan')->get();
    }

    /** The one whose dates and discount count: the latest. */
    public function subscriptionOf(Tenant $store): ?Subscription
    {
        return $store->subscriptions->sortByDesc('id')->first();
    }

    /** What renewing the stores on a plan with this billing cycle costs, each once. @return array<string, array<string, float>> cycle => currency => amount */
    public function subtotals(): array
    {
        return $this->subscriptions()->groupBy(fn (Subscription $one) => $one->plan->billing_cycle)->sortKeys()->map(self::sum(...))->all();
    }

    /** What renewing every store once costs. @return array<string, float> currency => amount */
    public function total(): array
    {
        return self::sum($this->subscriptions());
    }

    /** The payments of all stores, latest first. @return Collection<int, SubscriptionInvoice> */
    public function invoices(): Collection
    {
        return SubscriptionInvoice::whereIn('subscription_id', $this->stores->flatMap->subscriptions->pluck('id'))->latest()->latest('id')->get();
    }

    /** The name of the store a payment was for. */
    public function storeOf(SubscriptionInvoice $invoice): string
    {
        return $this->stores->first(fn (Tenant $store) => $store->subscriptions->contains('id', $invoice->subscription_id))->name;
    }

    /** @return Collection<int, Subscription> */
    private function subscriptions(): Collection
    {
        return $this->stores->map(fn (Tenant $store) => $this->subscriptionOf($store))->filter()->values();
    }

    /**
     * Only in currencies that all of them have a price in: a sum that leaves a store out would look too low.
     *
     * @param Collection<int, Subscription> $subscriptions
     * @return array<string, float>
     */
    private static function sum(Collection $subscriptions): array
    {
        $amounts = $subscriptions->map(fn (Subscription $one) => $one->amounts());
        $sums = [];
        foreach (array_keys($amounts->first() ?? []) as $code) {
            if ($amounts->every(fn (array $one) => isset($one[$code]))) {
                $sums[$code] = round($amounts->sum($code), 2);
            }
        }

        return $sums;
    }
}
