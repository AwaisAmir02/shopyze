<?php

namespace App\Services\Payments;

/** A payment provider. config/payments.php says which one is used. */
interface PaymentGateway
{
    /** Its key in config/payments.php, stored with every payment. */
    public function name(): string;

    /**
     * Start a payment. The payer comes back to $returnUrl whether or not they
     * paid: only status() says that.
     *
     * @param string $amount decimal, e.g. "2500.00"
     */
    public function checkout(string $amount, string $currency, string $description, string $returnUrl): Checkout;

    /** What the gateway says about a payment it started. */
    public function status(string $reference): PaymentStatus;
}
