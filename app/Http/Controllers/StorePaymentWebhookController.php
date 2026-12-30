<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidWebhook;
use App\Models\OrderPayment;
use App\Models\PaymentEvent;
use App\Models\Tenant;
use App\Services\Orders\OnlinePayments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Safepay reports the payments of a store's shoppers here, signed with the
 * secret of that store. On the central host, so that it goes on working when
 * the store's address changes.
 */
class StorePaymentWebhookController extends Controller
{
    public function __invoke(Request $request, OnlinePayments $payments, string $store)
    {
        $tenant = Tenant::find((int) $store);
        abort_unless($tenant && OnlinePayments::isSetUp($tenant), 404);

        try {
            $event = $payments->gateway($tenant)->webhook($request);
        } catch (InvalidWebhook $e) {
            Log::warning('Refused a payment webhook of a store', ['store' => $tenant->id, 'reason' => $e->getMessage()]);

            return response()->json(['message' => $e->getMessage()], 400);
        }

        app()->instance('tenant', $tenant);
        try {
            $record = PaymentEvent::firstOrCreate(['event_id' => $event->id], ['gateway' => "store-{$tenant->id}", 'type' => $event->type, 'payload' => $event->payload]);
            $payment = OrderPayment::where('reference', $event->reference)->first();
            // Settling twice changes nothing, so an event that got stuck halfway is simply done again.
            if ($payment && ! $record->processed_at && $payments->settle($payment, $event->result)) {
                $record->update(['processed_at' => now()]);
            }
        } finally {
            app()->forgetInstance('tenant');
        }

        return response()->json(['received' => true]);
    }
}
