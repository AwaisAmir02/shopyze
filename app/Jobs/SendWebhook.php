<?php

namespace App\Jobs;

use App\Models\Scopes\TenantScope;
use App\Models\WebhookDelivery;
use App\Plugins\StorePlugins;
use App\Plugins\Webhook\PublicAddress;
use App\Plugins\Webhook\WebhookPlugin;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Posts one event to the address the store has now. Tried again, later and later, until it is answered with 2xx. */
class SendWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    /** Seconds until the next try, after each one that failed. */
    public const WAITS = [60, 600, 3600, 21600];

    public int $tries = 5;

    public function __construct(public int $deliveryId, public string $body)
    {
    }

    public function handle(StorePlugins $plugins, PublicAddress $addresses): void
    {
        $delivery = WebhookDelivery::withoutGlobalScope(TenantScope::class)->with('tenant')->find($this->deliveryId);
        if (! $delivery || $delivery->delivered_at) {
            return;
        }
        $plugin = new WebhookPlugin;
        $store = $delivery->tenant;
        $settings = $plugins->settings($plugin, $store);
        if (! $settings['url'] || ! $store->isOperational() || ! $plugins->isOn($plugin, $store)) {
            $delivery->update(['error' => 'The plugin was turned off.', 'failed_at' => now()]);

            return;
        }

        [$status, $error] = $this->post($settings['url'], Crypt::decryptString($settings['secret']), $delivery, $addresses);
        $delivery->fill(['attempts' => $delivery->attempts + 1, 'status_code' => $status, 'error' => $error]);
        if ($error === null) {
            $delivery->fill(['delivered_at' => now()])->save();

            return;
        }
        $wait = self::WAITS[$delivery->attempts - 1] ?? null;
        $delivery->fill(['failed_at' => $wait ? null : now()])->save();
        if ($wait) {
            $this->release($wait);
        }
    }

    /** @return array{0: ?int, 1: ?string} the answer's status, and what went wrong if anything */
    private function post(string $url, string $secret, WebhookDelivery $delivery, PublicAddress $addresses): array
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (! $ip = $addresses->of($host)) {
            return [null, 'The address was not found on the internet.'];
        }

        try {
            // To the address that was looked at, and not where it may lead a moment later.
            $answer = Http::connectTimeout(3)->timeout(8)->withoutRedirecting()
                ->withOptions(['proxy' => '', 'curl' => [CURLOPT_RESOLVE => ["{$host}:443:{$ip}"], CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
                ->withHeaders([
                    'User-Agent' => 'GetShopyze-Webhook',
                    'X-Webhook-Event' => $delivery->event,
                    'X-Webhook-Id' => (string) $delivery->id,
                    'X-Webhook-Signature' => 'sha256=' . hash_hmac('sha256', $this->body, $secret),
                ])
                ->withBody($this->body, 'application/json')->post($url);
        } catch (ConnectionException) {
            return [null, 'No answer: it could not be reached, was too slow, or its certificate is not valid.'];
        }

        return [$answer->status(), $answer->successful() ? null : ($answer->redirect() ? 'It redirected to another address. Give that one in the settings.' : Str::limit("It answered with {$answer->status()}.", 200))];
    }
}
