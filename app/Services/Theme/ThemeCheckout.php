<?php

namespace App\Services\Theme;

use App\Models\PaymentEvent;
use App\Models\Tenant;
use App\Models\ThemeListing;
use App\Models\ThemePurchase;
use App\Services\Payments\GatewayEvent;
use App\Services\Payments\PaymentGateways;
use App\Services\Payments\PaymentResult;
use App\Services\Payments\PaymentStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Buying a theme. A purchase starts as pending and is only ever marked paid
 * by what the gateway itself says: its status, or a webhook it signed.
 */
class ThemeCheckout
{
    public function __construct(private PaymentGateways $gateways)
    {
    }

    /**
     * Start a purchase at the listed price.
     *
     * @param callable(ThemePurchase): string $returnUrl where the owner comes back to
     * @return string the gateway's page to send the owner to
     */
    public function start(Tenant $tenant, Theme $theme, ThemeListing $listing, callable $returnUrl): string
    {
        $gateway = $this->gateways->current();
        $purchase = ThemePurchase::create([
            'tenant_id' => $tenant->id,
            'tenant_slug' => $tenant->slug,
            'theme_key' => $theme->key,
            'price_paid' => $listing->price,
            'currency' => $listing->currency,
            'status' => PaymentStatus::Pending,
            'gateway' => $gateway->name(),
        ]);

        try {
            $checkout = $gateway->checkout($purchase->price_paid, $purchase->currency, "{$theme->name} theme", $returnUrl($purchase));
            $purchase->update(['gateway_reference' => $checkout->reference]);
        } catch (Throwable $e) {
            $purchase->update(['status' => PaymentStatus::Failed]);
            throw $e;
        }

        return $checkout->url;
    }

    /** Ask the gateway about a pending purchase. @return PaymentStatus the purchase's status after that */
    public function confirm(ThemePurchase $purchase): PaymentStatus
    {
        if ($purchase->status === PaymentStatus::Pending && $purchase->gateway_reference) {
            $this->settle($purchase, $this->gateways->get($purchase->gateway)->status($purchase->gateway_reference));
        }

        return $purchase->status;
    }

    /** Give up on a purchase nobody paid. A payment that still arrives later counts. */
    public function abandon(ThemePurchase $purchase): void
    {
        $this->settle($purchase, new PaymentResult(PaymentStatus::Failed));
    }

    /** Record a webhook event and apply it, once: a repeated event changes nothing. */
    public function handle(string $gateway, GatewayEvent $event): void
    {
        // Together, so an event is never on record without its effect.
        DB::transaction(function () use ($gateway, $event) {
            $record = PaymentEvent::createOrFirst(
                ['event_id' => $event->id],
                ['gateway' => $gateway, 'type' => $event->type, 'payload' => $event->payload],
            );
            if (! $record->wasRecentlyCreated) {
                return;
            }

            $purchase = ThemePurchase::withoutGlobalScopes()->where('gateway', $gateway)->where('gateway_reference', $event->reference)->first();
            if (! $purchase) {
                Log::warning('Payment event for an unknown purchase', ['gateway' => $gateway, 'event' => $event->id]);
            } elseif ($this->settle($purchase, $event->result)) {
                $record->update(['processed_at' => now()]);
            }
        });
    }

    /**
     * Apply what the gateway said. Paid is final here: a late "failed" of an
     * earlier attempt must not take a paid theme away.
     *
     * @return bool false when the result can't be applied and needs a person to look at it
     */
    private function settle(ThemePurchase $purchase, PaymentResult $result): bool
    {
        return DB::transaction(function () use ($purchase, $result) {
            // Webhook, return page and scheduled check can all arrive at once.
            $current = ThemePurchase::withoutGlobalScopes()->lockForUpdate()->findOrFail($purchase->id);
            $purchase->setRawAttributes($current->getAttributes(), true);

            if ($result->status === PaymentStatus::Refunded) {
                return false;
            }
            if ($result->status === PaymentStatus::Paid && ! $result->isFor($purchase->price_paid, $purchase->currency)) {
                Log::error('Theme payment of the wrong amount', ['purchase' => $purchase->id, 'paid' => $result->amount, 'currency' => $result->currency]);

                return false;
            }
            $open = in_array($purchase->status, [PaymentStatus::Pending, PaymentStatus::Failed], true);
            if ($open && $result->status !== PaymentStatus::Pending) {
                $purchase->update(['status' => $result->status]);
            }

            return true;
        });
    }
}
