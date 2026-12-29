<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidWebhook;
use App\Services\Payments\PaymentGateways;
use App\Services\Sales\ProductCheckouts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Payment gateways report here, on the central host. */
class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentGateways $gateways, ProductCheckouts $checkouts, string $gateway)
    {
        abort_unless($gateways->accepts($gateway), 404);

        try {
            $event = $gateways->get($gateway)->webhook($request);
        } catch (InvalidWebhook $e) {
            Log::warning('Refused a payment webhook', ['gateway' => $gateway, 'reason' => $e->getMessage()]);

            return response()->json(['message' => $e->getMessage()], 400);
        }

        $checkouts->handle($gateway, $event);

        return response()->json(['received' => true]);
    }
}
