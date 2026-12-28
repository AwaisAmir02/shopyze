<?php

namespace App\Services\Payments;

/** A webhook call a gateway has verified as its own. */
class GatewayEvent
{
    /** @param array<string, mixed> $payload the call as it was sent, for the record */
    public function __construct(
        public readonly string $id,
        public readonly string $type,
        public readonly string $reference,
        public readonly PaymentResult $result,
        public readonly array $payload,
    ) {
    }
}
