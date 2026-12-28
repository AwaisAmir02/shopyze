<?php

namespace App\Services\Payments;

use App\Exceptions\InvalidWebhook;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Safepay Express Checkout: the payer pays on Safepay's own page. A payment
 * is a "tracker" there, and its token (track_...) is our reference.
 *
 * https://safepay-docs.netlify.app/build-your-integration/express-checkout/
 */
class SafepayGateway implements PaymentGateway
{
    /** environment => [API, checkout page] */
    private const HOSTS = [
        'sandbox' => ['https://sandbox.api.getsafepay.com', 'https://sandbox.api.getsafepay.com'],
        'production' => ['https://api.getsafepay.com', 'https://getsafepay.com'],
    ];

    public function __construct(private Http $http)
    {
    }

    public function name(): string
    {
        return 'safepay';
    }

    public function checkout(string $amount, string $currency, string $description, string $returnUrl): Checkout
    {
        $reference = $this->string($this->call('POST', '/order/payments/v3/', [
            'merchant_api_key' => $this->config('api_key'),
            'intent' => 'CYBERSOURCE',
            'mode' => 'payment',
            'currency' => $currency,
            'amount' => (int) round((float) $amount * 100), // paisa, cents
            'include_fees' => false,
            'metadata' => ['source' => 'hosted', 'description' => $description],
        ]), 'data.tracker.token');

        // Lets the payer open the checkout page; it expires after an hour.
        $token = $this->string($this->call('POST', '/client/passport/v1/token'), 'data');

        return new Checkout($reference, $this->host(1) . '/embedded/?' . http_build_query([
            'tbt' => $token,
            'tracker' => $reference,
            'environment' => $this->config('environment'),
            'source' => 'hosted',
            'redirect_url' => $returnUrl,
            'cancel_url' => $returnUrl,
        ]));
    }

    public function status(string $reference): PaymentResult
    {
        $response = $this->call('GET', '/reporter/api/v1/payments/' . rawurlencode($reference));

        return $this->result(
            match ($this->string($response, 'data.tracker.state')) {
                // Part of the money back is still a paid theme.
                'TRACKER_ENDED', 'TRACKER_PARTIAL_REFUND' => PaymentStatus::Paid,
                'TRACKER_REFUNDED', 'TRACKER_VOIDED' => PaymentStatus::Refunded,
                'TRACKER_CANCELLED', 'TRACKER_EXPIRED', 'TRACKER_REVERSED' => PaymentStatus::Failed,
                default => PaymentStatus::Pending,
            },
            data_get($response, 'data.tracker.purchase_totals.quote_amount.amount'),
            data_get($response, 'data.tracker.purchase_totals.quote_amount.currency'),
        );
    }

    public function webhook(Request $request): GatewayEvent
    {
        // Without a secret anyone could compute the signature.
        $secret = config('safepay.webhook_secret') ?: throw new InvalidWebhook('Safepay webhooks are not set up.');
        $signature = strtolower(trim((string) $request->header('X-SFPY-SIGNATURE')));
        if (! hash_equals(hash_hmac('sha512', $request->getContent(), $secret), $signature)) {
            throw new InvalidWebhook('Wrong signature.');
        }

        $event = json_decode($request->getContent(), true);
        if (! is_string($event['token'] ?? null) || ! is_string($event['type'] ?? null) || ! is_array($event['data'] ?? null)) {
            throw new InvalidWebhook('Incomplete event.');
        }
        $data = $event['data'];

        return new GatewayEvent(
            $event['token'],
            $event['type'],
            // Not every event is about a payment.
            (string) ($data['tracker'] ?? ''),
            $this->result(
                match (true) {
                    $event['type'] === 'payment.succeeded' && ($data['state'] ?? null) === 'TRACKER_ENDED' => PaymentStatus::Paid,
                    // One attempt: the payer can try again on the same payment.
                    $event['type'] === 'payment.failed' => PaymentStatus::Failed,
                    in_array($event['type'], ['payment.refunded', 'void.succeeded'], true) => PaymentStatus::Refunded,
                    default => PaymentStatus::Pending,
                },
                $data['amount'] ?? null,
                $data['currency'] ?? null,
            ),
            $event,
        );
    }

    /** @param mixed $amount in paisa or cents */
    private function result(PaymentStatus $status, mixed $amount, mixed $currency): PaymentResult
    {
        return new PaymentResult(
            $status,
            is_numeric($amount) ? number_format($amount / 100, 2, '.', '') : null,
            is_string($currency) ? $currency : null,
        );
    }

    /** @throws \Illuminate\Http\Client\RequestException|\Illuminate\Http\Client\ConnectionException */
    private function call(string $method, string $path, ?array $body = null): array
    {
        return (array) $this->http->baseUrl($this->host(0))
            ->withHeaders(['X-SFPY-MERCHANT-SECRET' => $this->config('secret_key')])
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(20)
            ->send($method, $path, $body === null ? [] : ['json' => $body])
            ->throw()
            ->json();
    }

    private function string(array $response, string $key): string
    {
        $value = data_get($response, $key);

        return is_string($value) && $value !== '' ? $value : throw new RuntimeException("Safepay's answer has no {$key}.");
    }

    private function host(int $which): string
    {
        $environment = $this->config('environment');

        return self::HOSTS[$environment][$which] ?? throw new RuntimeException("Unknown Safepay environment \"{$environment}\".");
    }

    private function config(string $key): string
    {
        return config("safepay.{$key}") ?: throw new RuntimeException('Set SAFEPAY_' . strtoupper($key) . ' to take payments through Safepay.');
    }
}
