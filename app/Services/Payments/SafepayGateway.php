<?php

namespace App\Services\Payments;

use App\Exceptions\InvalidWebhook;
use App\Exceptions\RefundRefused;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Http\Client\RequestException;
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

    /** States of a payment whose money went back in full. */
    private const GIVEN_BACK = ['TRACKER_REFUNDED', 'TRACKER_VOIDED', 'TRACKER_REVERSED'];

    /** @param array<string, string>|null $keys of a store's own account (environment, api_key, secret_key, webhook_secret); null for ours, in config/safepay.php */
    public function __construct(private Http $http, private ?array $keys = null)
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
            'amount' => $this->minorUnits($amount),
            'include_fees' => false,
            'metadata' => ['source' => 'hosted', 'description' => $description],
        ]), 'data.tracker.token');

        return new Checkout($reference, $this->host(1) . '/embedded/?' . http_build_query([
            'tbt' => $this->token(), // lets the payer open the page, for an hour
            'tracker' => $reference,
            'environment' => $this->config('environment'),
            'source' => 'hosted',
            'redirect_url' => $returnUrl,
            'cancel_url' => $returnUrl,
        ]));
    }

    public function status(string $reference): PaymentResult
    {
        $payment = $this->payment($reference);

        return $this->result(
            match ($payment['state']) {
                // With part of the money back it is still paid for.
                'TRACKER_ENDED', 'TRACKER_PARTIAL_REFUND' => PaymentStatus::Paid,
                'TRACKER_REFUNDED', 'TRACKER_VOIDED', 'TRACKER_REVERSED' => PaymentStatus::Refunded,
                'TRACKER_CANCELLED', 'TRACKER_EXPIRED' => PaymentStatus::Failed,
                default => PaymentStatus::Pending,
            },
            data_get($payment, 'purchase_totals.quote_amount.amount'),
            data_get($payment, 'purchase_totals.quote_amount.currency'),
        );
    }

    /**
     * Safepay refunds a payment once it was sent for settlement (daily at 1 PM)
     * and reverses it before that. The refund is tried first, and the reversal
     * only when Safepay clearly refused it.
     */
    public function refund(string $reference, string $amount, string $currency): void
    {
        $payment = $this->payment($reference);
        if (in_array($payment['state'], self::GIVEN_BACK, true)) {
            return; // in the Safepay dashboard, or by an earlier try whose answer got lost
        }
        if ($payment['state'] === 'TRACKER_PARTIAL_REFUND') {
            throw new RefundRefused('Part of this payment was already refunded at Safepay. Refund the rest in the Safepay dashboard, then press Refund here again.');
        }
        if ($payment['state'] !== 'TRACKER_ENDED') {
            throw new RefundRefused("Safepay can't refund this payment: its state there is {$payment['state']}.");
        }

        $path = '/order/payments/v3/' . rawurlencode($reference);
        $refused = $this->giveBack("{$path}/refund", ['currency' => $currency, 'amount' => $this->minorUnits($amount)]);
        if ($refused === null) {
            return;
        }

        $authorization = collect($payment['attempts'] ?? [])->pluck('authorization.token')->filter()->last();
        $notReversed = $authorization
            ? $this->giveBack("{$path}/reversal", ['authorization' => $authorization])
            : 'no authorization was found for it';
        if ($notReversed !== null) {
            throw new RefundRefused("Safepay refused the refund ({$refused}) and the payment can't be reversed either ({$notReversed}). Nothing was changed. Cards can be refunded for 90 days, and a payment not yet sent for settlement can only be reversed: see it in the Safepay dashboard.");
        }
    }

    /** Whether Safepay knows the secret key. */
    public function acceptsKeys(): bool
    {
        try {
            $this->token();
        } catch (RequestException $e) {
            if (in_array($e->response->status(), [400, 401, 403, 404], true)) {
                return false;
            }
            throw $e;
        }

        return true;
    }

    /** Part of a payment. Unlike a whole one it can't be checked before a second try, so an unclear answer is for a person. */
    public function refundPart(string $reference, string $amount, string $currency): void
    {
        $state = $this->payment($reference)['state'];
        if (! in_array($state, ['TRACKER_ENDED', 'TRACKER_PARTIAL_REFUND'], true)) {
            throw new RefundRefused("Safepay can't refund this payment: its state there is {$state}.");
        }
        $refused = $this->giveBack('/order/payments/v3/' . rawurlencode($reference) . '/refund', ['currency' => $currency, 'amount' => $this->minorUnits($amount)],
            ['TRACKER_PARTIAL_REFUND', ...self::GIVEN_BACK], 'Safepay gave no clear answer, so the money may or may not have gone back. Look at the payment in your Safepay dashboard before you try again.');
        if ($refused !== null) {
            throw new RefundRefused("Safepay refused the refund ({$refused}). Part of a payment can be refunded once it was sent for settlement, which happens daily.");
        }
    }

    /**
     * @param list<string> $done the states that mean it worked
     * @return string|null why Safepay refused, or null when the money went back
     */
    private function giveBack(string $path, array $body, array $done = self::GIVEN_BACK,
        string $unclear = 'Safepay gave no clear answer, so the money may or may not have gone back. Press Refund again in a few minutes: the payment is checked first, so it is never refunded twice.'): ?string
    {
        try {
            $state = data_get($this->call('POST', $path, $body, $this->token()), 'data.tracker.state');
        } catch (RequestException $e) {
            if ($e->response->clientError() && ! in_array($e->response->status(), [401, 403, 408, 429], true)) {
                return implode('; ', array_filter((array) $e->response->json('status.errors'), 'is_string')) ?: "HTTP {$e->response->status()}";
            }
            report($e);
            throw new RefundRefused($unclear);
        } catch (ConnectionException $e) {
            report($e);
            throw new RefundRefused($unclear);
        }

        return in_array($state, $done, true) ? null : throw new RefundRefused($unclear);
    }

    public function webhook(Request $request): GatewayEvent
    {
        // Without a secret anyone could compute the signature.
        $secret = $this->value('webhook_secret') ?: throw new InvalidWebhook('Safepay webhooks are not set up.');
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
                    // In full; "void.succeeded" can also mean that a refund was undone.
                    in_array($event['type'], ['payment.refunded', 'void.succeeded', 'authorization.reversed'], true)
                        && in_array($data['state'] ?? null, self::GIVEN_BACK, true)
                        && ($data['void_type'] ?? null) !== 'REFUND' => PaymentStatus::Refunded,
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

    /** The payment as Safepay has it. Its docs show it both in "data" and in "data.tracker"; this reads either. */
    private function payment(string $reference): array
    {
        $data = (array) ($this->call('GET', '/reporter/api/v1/payments/' . rawurlencode($reference))['data'] ?? []);
        $payment = is_array($data['tracker'] ?? null) ? $data['tracker'] + $data : $data;
        $this->string($payment, 'state');

        return $payment;
    }

    private function minorUnits(string $amount): int
    {
        return (int) round((float) $amount * 100); // paisa, cents
    }

    private function token(): string
    {
        return $this->string($this->call('POST', '/client/passport/v1/token'), 'data');
    }

    /**
     * @param string|null $token authenticates instead of the secret key, for refunds
     * @throws RequestException|ConnectionException
     */
    private function call(string $method, string $path, ?array $body = null, ?string $token = null): array
    {
        return (array) $this->http->baseUrl($this->host(0))
            ->withHeaders($token ? ['Authorization' => "Bearer {$token}"] : ['X-SFPY-MERCHANT-SECRET' => $this->config('secret_key')])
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
        return $this->value($key) ?: throw new RuntimeException('Set SAFEPAY_' . strtoupper($key) . ' to take payments through Safepay.');
    }

    /** A store's missing key is never replaced by ours. */
    private function value(string $key): ?string
    {
        return $this->keys === null ? config("safepay.{$key}") : ($this->keys[$key] ?? null);
    }
}
