<?php

namespace App\Services\Payments;

use App\Exceptions\InvalidWebhook;
use App\Exceptions\RefundRefused;
use Illuminate\Http\Request;

/** A payment provider. config/payments.php says which one is used. */
interface PaymentGateway
{
    /** Its key in config/payments.php, stored with every payment. */
    public function name(): string;

    /**
     * Start a payment. The payer comes back to $returnUrl whether or not they
     * paid: only status() and a verified webhook say that.
     *
     * @param string $amount decimal, e.g. "2500.00"
     */
    public function checkout(string $amount, string $currency, string $description, string $returnUrl): Checkout;

    /** What the gateway says now about a payment it started. */
    public function status(string $reference): PaymentResult;

    /**
     * Give a whole payment back. Returns once the gateway has confirmed it, and
     * at once when the payment was given back before.
     *
     * @throws RefundRefused
     */
    public function refund(string $reference, string $amount, string $currency): void;

    /** Give part of a payment back. @throws RefundRefused */
    public function refundPart(string $reference, string $amount, string $currency): void;

    /**
     * Read a webhook call, after checking that this gateway really sent it.
     *
     * @throws InvalidWebhook
     */
    public function webhook(Request $request): GatewayEvent;
}
