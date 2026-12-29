<?php

namespace App\Services\Sales;

use App\Models\PaymentEvent;
use App\Models\Purchase;
use App\Models\Scopes\TenantScope;
use App\Services\Payments\GatewayEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** What gateways report about payments, for whatever was bought with them. */
class PaymentEvents
{
    /** Record a webhook event and apply it, once: a repeated event changes nothing. */
    public function handle(string $gateway, GatewayEvent $event): void
    {
        // Before the transaction: MySQL would show the rest of it everything as it was at this first look.
        $purchase = Purchase::withoutGlobalScope(TenantScope::class)->where('gateway', $gateway)->where('gateway_reference', $event->reference)->first();

        // Together, so an event is never on record without its effect.
        DB::transaction(function () use ($gateway, $event, $purchase) {
            $record = PaymentEvent::createOrFirst(
                ['event_id' => $event->id],
                ['gateway' => $gateway, 'type' => $event->type, 'payload' => $event->payload],
            );
            if (! $record->wasRecentlyCreated) {
                return;
            }

            if (! $purchase) {
                Log::warning('Payment event for an unknown purchase', ['gateway' => $gateway, 'event' => $event->id]);
            } elseif ($purchase->product_type->checkout()->settle($purchase, $event->result)) {
                $record->update(['processed_at' => now()]);
            }
        });
    }
}
