<?php

namespace App\Services\Payments;

/** What a gateway says about one payment. The amount is what the payer was charged. */
class PaymentResult
{
    public function __construct(
        public readonly PaymentStatus $status,
        public readonly ?string $amount = null,
        public readonly ?string $currency = null,
    ) {
    }

    public function isFor(string $amount, string $currency): bool
    {
        return $this->amount !== null
            && number_format((float) $this->amount, 2, '.', '') === number_format((float) $amount, 2, '.', '')
            && strcasecmp((string) $this->currency, $currency) === 0;
    }
}
