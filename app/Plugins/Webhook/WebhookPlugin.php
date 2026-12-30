<?php

namespace App\Plugins\Webhook;

use App\Jobs\SendWebhook;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Tenant;
use App\Models\WebhookDelivery;
use App\Plugins\Plugin;
use App\Plugins\StoreEvent;
use App\Plugins\StorePlugins;
use App\Support\TenantUrl;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * Posts what happens in the store to an address of the owner's own, as JSON
 * and signed. What it sends is documented at /developers: keep both the same.
 */
class WebhookPlugin extends Plugin
{
    public const KEY = 'webhook';

    /** Sent by the owner from the Deliveries screen, to try their address. */
    public const TEST = 'test';

    /**
     * A name on the internet and nothing else: no numbers for a host, no port
     * and no password. PublicAddress looks at where the name leads.
     */
    private const URL = '#^https://([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z][a-z0-9-]*[a-z0-9](/[^\s\#]*|\?[^\s\#]*)?\z#i';

    public function key(): string
    {
        return self::KEY;
    }

    public function name(): string
    {
        return 'Custom Webhook';
    }

    public function description(): string
    {
        return 'Connect your store to your own software. When an order is placed, its status changes or a customer is added, we send the details to an address you choose.';
    }

    public function settingsView(): ?string
    {
        return 'plugins.webhook.settings';
    }

    public function defaults(): array
    {
        return ['url' => null, 'events' => array_keys(StoreEvent::NAMES), 'secret' => null];
    }

    public function rules(): array
    {
        return [
            'url' => ['required', 'string', 'max:500', 'regex:' . self::URL],
            'events' => ['required', 'array', 'in:' . implode(',', array_keys(StoreEvent::NAMES))],
            'secret' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'url.*' => 'Give the full address, such as https://example.com/webhooks. It has to start with https:// and be a website that anyone on the internet can reach, without a port number.',
            'events.*' => 'Choose at least one event.',
        ];
    }

    /** The secret is ours to make: the form only says when it wants a new one. */
    public function prepare(array $input): array
    {
        $secret = app(StorePlugins::class)->settings($this)['secret'];
        $wantsNew = ($input['secret'] ?? null) === 'new';

        return ['url' => is_string($input['url'] ?? null) ? trim($input['url']) : null, 'secret' => $secret && ! $wantsNew ? $secret : Crypt::encryptString(Str::random(40))] + $input;
    }

    public function screens(): array
    {
        return ['client.plugins.webhook.deliveries.index' => 'Deliveries'];
    }

    public function storeEvent(StoreEvent $event): void
    {
        if (! in_array($event->name, app(StorePlugins::class)->settings($this, $event->store)['events'], true)) {
            return;
        }
        $subject = $event->subject;
        $this->send($event->store, $event->name, $subject instanceof Order ? "#{$subject->order_number}" : $subject->name, $subject instanceof Order
            ? ['order' => $this->order($subject) + ($event->previousStatus ? ['previous_status' => $event->previousStatus] : [])]
            : ['customer' => $this->customer($subject)]);
    }

    /** False when no address was given yet. */
    public function send(Tenant $store, string $event, ?string $about, array $data): bool
    {
        if (! app(StorePlugins::class)->settings($this, $store)['url']) {
            return false;
        }
        $delivery = WebhookDelivery::create(['tenant_id' => $store->id, 'event' => $event, 'about' => $about === null ? null : Str::limit($about, 90)]);
        SendWebhook::dispatch($delivery->id, json_encode([
            'id' => $delivery->id,
            'event' => $event,
            'created_at' => now()->toIso8601String(),
            'store' => ['name' => $store->name, 'url' => TenantUrl::forTenant($store)],
            'data' => $data,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));

        return true;
    }

    private function order(Order $order): array
    {
        $order = $order->fresh(['items.product', 'items.variant', 'customer']) ?? $order;

        return [
            'number' => $order->order_number,
            'status' => $order->status,
            'payment_status' => $order->payment_status,
            'payment_method' => $order->payment_method,
            'source' => $order->source ?? 'online',
            'created_at' => $order->created_at->toIso8601String(),
            'currency' => $order->currency_code,
            'subtotal' => (float) $order->subtotal,
            'discount' => (float) $order->coupon_discount,
            'shipping' => (float) $order->shipping_cost,
            'tax' => (float) $order->tax_cost,
            'total' => (float) $order->total,
            'paid_with_gift_card' => (float) $order->gift_card_amount,
            'shipping_method' => $order->shipping_method,
            'shipping_address' => $order->addressParts() ?: null,
            'phone' => $order->phone(),
            'tracking_number' => $order->tracking_number,
            'customer' => $order->customer ? $this->customer($order->customer) : null,
            'items' => $order->items->map(fn (OrderItem $item) => [
                'product_id' => $item->product_id,
                'variant_id' => $item->variant_id,
                'sku' => $item->variant?->sku ?: $item->product?->sku,
                'name' => $item->label(),
                'qty' => $item->qty,
                'price' => (float) $item->price,
            ])->all(),
        ];
    }

    private function customer(Customer $customer): array
    {
        return ['id' => $customer->id, 'name' => $customer->name, 'email' => $customer->email, 'phone' => $customer->phone, 'created_at' => $customer->created_at?->toIso8601String()];
    }
}
