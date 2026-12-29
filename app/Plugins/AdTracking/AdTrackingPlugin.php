<?php

namespace App\Plugins\AdTracking;

use App\Plugins\Plugin;
use App\Plugins\StorePlugins;
use App\Services\Storefront\ShopEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Tells Meta, Google Analytics and TikTok about page views, products added to
 * the cart and orders. The owner gives their IDs only; the scripts are ours
 * (plugins/ad-tracking/head). Names, emails, phones and addresses of shoppers
 * are never part of an event.
 */
class AdTrackingPlugin extends Plugin
{
    public function key(): string
    {
        return 'ad-tracking';
    }

    public function name(): string
    {
        return 'Ad Tracking';
    }

    public function description(): string
    {
        return 'See which ads bring you visitors and orders. Connect Meta Pixel, Google Analytics and TikTok Pixel with just their IDs, no code needed.';
    }

    public function isPaid(): bool
    {
        return true;
    }

    public function settingsView(): ?string
    {
        return 'plugins.ad-tracking.settings';
    }

    public function headView(): ?string
    {
        return 'plugins.ad-tracking.head';
    }

    public function defaults(): array
    {
        return ['meta_pixel_id' => null, 'google_analytics_id' => null, 'tiktok_pixel_id' => null];
    }

    public function rules(): array
    {
        return [
            'meta_pixel_id' => ['nullable', 'string', 'regex:/^[0-9]{10,20}\z/'],
            'google_analytics_id' => ['nullable', 'string', 'regex:/^G-[A-Z0-9]{6,20}\z/'],
            'tiktok_pixel_id' => ['nullable', 'string', 'regex:/^[A-Z0-9]{15,30}\z/'],
        ];
    }

    public function messages(): array
    {
        return [
            'meta_pixel_id.*' => 'That is not a Meta Pixel ID. It has only digits, usually 15 or 16 of them. Copy it from Meta Events Manager.',
            'google_analytics_id.*' => 'That is not a Google Analytics measurement ID. It starts with "G-". Copy it from Admin → Data streams.',
            'tiktok_pixel_id.*' => 'That is not a TikTok Pixel ID. It has only letters and digits, usually 20 of them. Copy it from TikTok Events Manager.',
        ];
    }

    public function prepare(array $input): array
    {
        return array_map(fn ($value) => is_string($value) ? strtoupper(trim($value)) : $value, $input);
    }

    /**
     * Whether visits to this page are counted. The owner's previews are not.
     * Nor is the page where a customer sets a new password, or the one opened
     * from there: the services are sent both addresses, and that one has the
     * customer's reset code in it.
     */
    public function tracks(Request $request): bool
    {
        return $request->routeIs('storefront.*')
            && ! $request->routeIs('storefront.password.*')
            && ! Str::contains((string) $request->headers->get('referer'), '/reset-password');
    }

    /** @return array<string, array{0: string, 1: array, 2?: string}>|null service => [its name for the event, data, an ID that lets it drop repeats] */
    public function shopEvent(ShopEvent $event): ?array
    {
        $settings = app(StorePlugins::class)->settings($this);

        return array_filter([
            'meta' => $settings['meta_pixel_id'] ? $this->forMeta($event) : null,
            'google' => $settings['google_analytics_id'] ? $this->forGoogle($event) : null,
            'tiktok' => $settings['tiktok_pixel_id'] ? $this->forTikTok($event) : null,
        ]) ?: null;
    }

    /** https://developers.facebook.com/docs/meta-pixel/reference */
    private function forMeta(ShopEvent $event): array
    {
        $data = [
            'content_type' => 'product',
            'content_ids' => array_column($event->items, 'id'),
            'contents' => array_map(fn (array $item) => ['id' => $item['id'], 'quantity' => $item['qty']], $event->items),
            'currency' => $event->currency,
        ];

        return $event->order
            ? ['Purchase', $data + ['value' => (float) $event->order->total, 'num_items' => array_sum(array_column($event->items, 'qty'))], $event->order->order_number]
            : ['AddToCart', $data + ['value' => $event->value]];
    }

    /** https://developers.google.com/analytics/devguides/collection/ga4/reference/events */
    private function forGoogle(ShopEvent $event): array
    {
        $data = [
            'currency' => $event->currency,
            'value' => $event->value,
            'items' => array_map(fn (array $item) => array_filter([
                'item_id' => $item['id'], 'item_name' => $item['name'], 'item_variant' => $item['variant'], 'price' => $item['price'], 'quantity' => $item['qty'],
            ], fn ($value) => $value !== null), $event->items),
        ];

        return $event->order
            ? ['purchase', ['transaction_id' => $event->order->order_number, 'shipping' => (float) $event->order->shipping_cost, 'tax' => (float) $event->order->tax_cost] + $data]
            : ['add_to_cart', $data];
    }

    /** https://ads.tiktok.com/help/article/standard-events-parameters */
    private function forTikTok(ShopEvent $event): array
    {
        $data = [
            'content_type' => 'product',
            'contents' => array_map(fn (array $item) => [
                'content_id' => $item['id'], 'content_name' => $item['name'], 'price' => $item['price'], 'quantity' => $item['qty'],
            ], $event->items),
            'currency' => $event->currency,
        ];

        return $event->order
            ? ['Purchase', $data + ['value' => (float) $event->order->total], $event->order->order_number]
            : ['AddToCart', $data + ['value' => $event->value]];
    }
}
