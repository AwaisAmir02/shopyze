<?php

namespace App\Services\Sales;

use App\Models\PaymentEvent;
use App\Models\Purchase;
use App\Models\Scopes\TenantScope;
use App\Services\Payments\GatewayEvent;
use App\Services\Theme\ThemeCheckout;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** The checkout of every ProductType, for callers that only have a payment, such as webhooks. */
class ProductCheckouts
{
    public function __construct(private Container $container)
    {
    }

    public function for(ProductType $type): ProductCheckout
    {
        return $this->container->make(match ($type) {
            ProductType::Theme => ThemeCheckout::class,
        });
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

            $purchase = Purchase::withoutGlobalScope(TenantScope::class)->where('gateway', $gateway)->where('gateway_reference', $event->reference)->first();
            if (! $purchase) {
                Log::warning('Payment event for an unknown purchase', ['gateway' => $gateway, 'event' => $event->id]);
            } elseif ($this->for($purchase->product_type)->settle($purchase, $event->result)) {
                $record->update(['processed_at' => now()]);
            }
        });
    }
}
