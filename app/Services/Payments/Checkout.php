<?php

namespace App\Services\Payments;

/** A payment started at a gateway: its reference there, and the page to send the payer to. */
class Checkout
{
    public function __construct(
        public readonly string $reference,
        public readonly string $url,
    ) {
    }
}
