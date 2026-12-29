<?php

namespace App\Http\Controllers\Client\Concerns;

use App\Models\Purchase;
use App\Services\Payments\PaymentStatus;
use App\Services\Sales\ProductCheckout;
use Throwable;

/** For screens where the owner buys something. The controller has a back(level, message) to its screen. */
trait TakesPayments
{
    /** Send the owner to the gateway, or back with a message when it can't be reached. */
    private function startPayment(callable $start)
    {
        try {
            return $start();
        } catch (Throwable $e) {
            report($e);

            return $this->back('error', 'The payment could not be started. Please try again later.');
        }
    }

    /** Ask the gateway whether it was paid. No answer yet counts as not confirmed. */
    private function outcome(ProductCheckout $checkout, Purchase $purchase): PaymentStatus
    {
        try {
            return $checkout->confirm($purchase);
        } catch (Throwable $e) {
            report($e);

            return PaymentStatus::Pending;
        }
    }
}
