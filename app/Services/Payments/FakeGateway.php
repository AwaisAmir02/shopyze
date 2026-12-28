<?php

namespace App\Services\Payments;

use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * For development and tests: every payment counts as paid at once, noted in
 * the session. No money moves, so it refuses to run in production.
 */
class FakeGateway implements PaymentGateway
{
    private const SESSION_KEY = 'fake_payments';

    public function __construct(private Session $session)
    {
        if (app()->isProduction()) {
            throw new RuntimeException('The fake payment gateway cannot be used in production. Set PAYMENT_GATEWAY.');
        }
    }

    public function name(): string
    {
        return 'fake';
    }

    public function checkout(string $amount, string $currency, string $description, string $returnUrl): Checkout
    {
        $reference = 'fake_' . Str::ulid();
        $this->session->put(self::SESSION_KEY . ".{$reference}", PaymentStatus::Paid->value);

        return new Checkout($reference, $returnUrl);
    }

    public function status(string $reference): PaymentStatus
    {
        return PaymentStatus::from($this->session->get(self::SESSION_KEY . ".{$reference}", PaymentStatus::Pending->value));
    }
}
