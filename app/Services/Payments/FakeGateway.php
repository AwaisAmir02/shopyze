<?php

namespace App\Services\Payments;

use App\Exceptions\InvalidWebhook;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * For development and tests: a payment gets the status of
 * config('payments.fake_outcome') at once, "paid" by default. Payments are
 * kept in the cache, where the scheduled check sees them too. No money moves,
 * so it refuses to run in production.
 *
 * Its webhook body is {"id", "type", "reference", "status", "amount",
 * "currency"}, signed with sign() in the X-Fake-Signature header.
 */
class FakeGateway implements PaymentGateway
{
    public function __construct(private Repository $cache)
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
        $this->record($reference, PaymentStatus::from(config('payments.fake_outcome')), $amount, $currency);

        return new Checkout($reference, $returnUrl);
    }

    public function status(string $reference): PaymentResult
    {
        $payment = $this->cache->get($this->key($reference));

        return $payment
            ? new PaymentResult(PaymentStatus::from($payment['status']), $payment['amount'], $payment['currency'])
            : new PaymentResult(PaymentStatus::Pending);
    }

    public function refund(string $reference, string $amount, string $currency): void
    {
        $this->record($reference, PaymentStatus::Refunded, $amount, $currency);
    }

    /** The payment stays paid, as at Safepay. */
    public function refundPart(string $reference, string $amount, string $currency): void
    {
    }

    public function webhook(Request $request): GatewayEvent
    {
        if (! hash_equals($this->sign($request->getContent()), (string) $request->header('X-Fake-Signature'))) {
            throw new InvalidWebhook('Wrong signature.');
        }

        $event = json_decode($request->getContent(), true);
        $status = PaymentStatus::tryFrom((string) ($event['status'] ?? ''));
        if (! $status || empty($event['id']) || empty($event['type']) || empty($event['reference'])) {
            throw new InvalidWebhook('Incomplete event.');
        }

        return new GatewayEvent(
            $event['id'],
            $event['type'],
            $event['reference'],
            new PaymentResult($status, $event['amount'] ?? null, $event['currency'] ?? null),
            $event,
        );
    }

    /** Set what status() says about a payment, e.g. to complete a pending one. */
    public function record(string $reference, PaymentStatus $status, string $amount, string $currency): void
    {
        $this->cache->put($this->key($reference), ['status' => $status->value, 'amount' => $amount, 'currency' => $currency], now()->addWeek());
    }

    public function sign(string $body): string
    {
        return hash_hmac('sha256', $body, config('app.key'));
    }

    private function key(string $reference): string
    {
        return "fake_payment:{$reference}";
    }
}
