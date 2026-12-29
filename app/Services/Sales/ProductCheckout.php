<?php

namespace App\Services\Sales;

use App\Exceptions\RefundRefused;
use App\Models\ActivityLog;
use App\Models\ProductListing;
use App\Models\Purchase;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Services\Payments\PaymentGateways;
use App\Services\Payments\PaymentResult;
use App\Services\Payments\PaymentStatus;
use App\Support\Currency;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Buying something from GetShopyze, and giving the money back. A purchase starts as pending and is only
 * ever marked paid by what the gateway itself says: its status, or a webhook it signed.
 *
 * Every ProductType has its own subclass (see ProductType::checkout()), which says what getting and losing the
 * product does to the store. That runs in the transaction that settles the purchase, often without a store bound:
 * on the central host for a webhook, or in the scheduled check.
 */
abstract class ProductCheckout
{
    public function __construct(private PaymentGateways $gateways)
    {
    }

    /** @return class-string<Purchase> the purchases of this type */
    abstract protected function purchases(): string;

    /** The store just paid for the product; called once per purchase. */
    protected function got(Tenant $store, Purchase $purchase): void
    {
    }

    /**
     * A purchase of the store no longer counts. The product goes, unless the store may still use it.
     *
     * @param string $because "was refunded", for the activity log
     */
    abstract protected function lost(Tenant $store, Purchase $purchase, string $because): void;

    /**
     * Start a purchase at the listed price.
     *
     * @param string $description what is bought, for the gateway
     * @param callable(Purchase): string $returnUrl where the owner comes back to
     * @return string the gateway's page to send the owner to
     */
    protected function begin(Tenant $tenant, ProductListing $listing, string $description, callable $returnUrl): string
    {
        $gateway = $this->gateways->current();
        $purchase = $this->purchases()::create([
            'tenant_id' => $tenant->id,
            'tenant_slug' => $tenant->slug,
            'product_key' => $listing->product_key,
            'price_paid' => $listing->price,
            'currency' => $listing->currency,
            'status' => PaymentStatus::Pending,
            'gateway' => $gateway->name(),
        ]);

        try {
            $checkout = $gateway->checkout($purchase->price_paid, $purchase->currency, $description, $returnUrl($purchase));
            $purchase->update(['gateway_reference' => $checkout->reference]);
        } catch (Throwable $e) {
            $purchase->update(['status' => PaymentStatus::Failed]);
            throw $e;
        }

        return $checkout->url;
    }

    /** Ask the gateway about a purchase that isn't known to be paid. @return PaymentStatus the purchase's status after that */
    public function confirm(Purchase $purchase): PaymentStatus
    {
        if ($purchase->isOpen() && $purchase->gateway_reference) {
            $this->settle($purchase, $this->gateways->get($purchase->gateway)->status($purchase->gateway_reference));
        }

        return $purchase->status;
    }

    /**
     * Ask the gateway whether a paid purchase was refunded there, without us hearing of it. Nothing but a
     * full refund counts: any other answer leaves the store what it paid for.
     *
     * @return PaymentStatus the purchase's status after that
     */
    public function confirmPaid(Purchase $purchase): PaymentStatus
    {
        if ($purchase->isRefundable() && $purchase->gateway_reference) {
            $result = $this->gateways->get($purchase->gateway)->status($purchase->gateway_reference);
            if ($result->status === PaymentStatus::Refunded) {
                $this->settle($purchase, $result);
            }
        }

        return $purchase->status;
    }

    /**
     * Ask about a store's latest unpaid purchases of a product before it starts another one: they may have
     * paid already, in another tab or with the confirmation still on its way.
     */
    public function confirmUnpaid(Tenant $tenant, string $productKey): void
    {
        $this->purchases()::where('tenant_id', $tenant->id)->where('product_key', $productKey)->open()->latest('id')->take(3)->get()
            ->each(fn (Purchase $purchase) => $this->confirm($purchase));
    }

    /** Give up on a purchase nobody paid. A payment that still arrives later counts. */
    public function abandon(Purchase $purchase): void
    {
        $this->settle($purchase, new PaymentResult(PaymentStatus::Failed));
    }

    /**
     * Give the money back through the gateway it was paid at. The store loses
     * what it bought only once the gateway has confirmed it.
     *
     * @throws RefundRefused
     */
    public function refund(Purchase $purchase): void
    {
        $lock = Cache::lock("{$purchase->product_type->value}-refund:{$purchase->id}", 120);
        if (! $lock->get()) {
            throw new RefundRefused('This purchase is already being refunded.');
        }

        try {
            $purchase->refresh();
            if (! $purchase->isRefundable()) {
                throw new RefundRefused('Only a purchase that was paid for can be refunded.');
            }
            $this->gateways->get($purchase->gateway)->refund($purchase->gateway_reference, $purchase->price_paid, $purchase->currency);
            $this->settle($purchase, new PaymentResult(PaymentStatus::Refunded));
        } finally {
            $lock->release();
        }
    }

    /** Take back what a store was given for free. @return bool false when it wasn't free: a paid one is refunded instead */
    public function revoke(Purchase $purchase): bool
    {
        return DB::transaction(function () use ($purchase) {
            [$store, $current] = $this->lock($purchase);
            if (! $current->isFree()) {
                return false;
            }
            $current->delete();
            $this->log('revoked', "Took back the free {$this->product($current)} from {$current->tenant_slug}", $current);
            $store && $this->lost($store, $current, 'was taken back');

            return true;
        });
    }

    /**
     * Apply what the gateway said, and bring $purchase up to date.
     *
     * @return bool false when the result can't be applied and needs a person to look at it
     */
    public function settle(Purchase $purchase, PaymentResult $result): bool
    {
        return DB::transaction(function () use ($purchase, $result) {
            [$store, $current] = $this->lock($purchase);
            $applied = $this->apply($current, $result, $store);
            $purchase->setRawAttributes($current->getAttributes(), true);

            return $applied;
        });
    }

    /**
     * Webhook, return page, scheduled check and refunds can all arrive at once. The store is locked first, as
     * wherever what it owns or uses changes: of two refunds the second one must see the first.
     *
     * @return array{0: ?Tenant, 1: Purchase} the store, null when it was deleted, and the purchase as it is now
     */
    private function lock(Purchase $purchase): array
    {
        $store = $purchase->tenant_id ? Tenant::lockForUpdate()->find($purchase->tenant_id) : null;

        return [$store, $this->purchases()::withoutGlobalScope(TenantScope::class)->lockForUpdate()->findOrFail($purchase->id)];
    }

    /** Only a refund takes away what was paid for, not a late "failed" of an earlier attempt; and refunded is final. */
    private function apply(Purchase $purchase, PaymentResult $result, ?Tenant $store): bool
    {
        if ($result->status === PaymentStatus::Refunded) {
            if ($purchase->status !== PaymentStatus::Refunded) {
                $purchase->update(['status' => PaymentStatus::Refunded, 'problem' => null]);
                $this->log('refunded', "Refunded {$purchase->formattedPrice()} for the {$this->product($purchase)} to {$purchase->tenant_slug}", $purchase);
                $store && $this->lost($store, $purchase, 'was refunded');
            }

            return true;
        }
        if ($result->status === PaymentStatus::Paid && ! $result->isFor($purchase->price_paid, $purchase->currency)) {
            $this->wrongAmount($purchase, $result);

            return false;
        }
        if ($purchase->isOpen() && $result->status !== PaymentStatus::Pending) {
            $isPaid = $result->status === PaymentStatus::Paid;
            $purchase->update(['status' => $result->status] + ($isPaid ? ['problem' => null] : []));
            if ($isPaid) {
                $this->log('purchased', "{$purchase->tenant_slug} bought the {$this->product($purchase)} for {$purchase->formattedPrice()}", $purchase);
                $store && $this->got($store, $purchase);
            }
        }

        return true;
    }

    /** Money came in that doesn't buy the product: the super admin sees it on the Sales screen. */
    private function wrongAmount(Purchase $purchase, PaymentResult $result): void
    {
        $paid = $result->amount === null ? 'an unknown amount' : Currency::format($result->amount, $result->currency);
        $problem = "The gateway says {$paid} was paid instead of {$purchase->formattedPrice()}.";
        if ($purchase->isOpen() && $purchase->problem !== $problem) {
            $purchase->update(['problem' => $problem]);
            Log::error(ucfirst($purchase->product_type->value) . ' payment of the wrong amount', ['purchase' => $purchase->id, 'paid' => $result->amount, 'currency' => $result->currency]);
        }
    }

    /** "Bold theme", "Ad Tracking plugin" */
    private function product(Purchase $purchase): string
    {
        return $purchase->product_type->sales()->name($purchase->product_key) . ' ' . $purchase->product_type->value;
    }

    private function log(string $event, string $description, Purchase $purchase): void
    {
        ActivityLog::log("{$purchase->product_type->value}.{$event}", $description, $purchase, null, $purchase->tenant_id);
    }
}
