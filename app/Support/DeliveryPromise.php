<?php

namespace App\Support;

use App\Models\Market;
use App\Models\Page;
use App\Models\ShippingMethod;

/** What a product page says of delivery and returns: only what the store itself has set. */
class DeliveryPromise
{
    /** "Free delivery in 3-5 days", from the cheapest way to deliver to where the shopper is. */
    public static function delivery(): ?string
    {
        $market = Market::of(Market::visitorCountry());
        // Fetching it at the store costs nothing either, but that is no free delivery.
        $methods = ($market ? $market->methods() : ShippingMethod::all())->reject(fn ($method) => preg_match('/pick\s*-?up|collect/i', $method->name));
        if (! $cheapest = $methods->sortBy(fn ($method) => (float) $method->cost)->first()) {
            return null;
        }

        $price = $market ? Currency::format($cheapest->cost, $market->currency_code) : Currency::price($cheapest->cost);
        $delivery = match (true) {
            (float) $cheapest->cost === 0.0 => __('Free delivery'),
            $methods->count() > 1 => __('Delivery from :price', ['price' => $price]),
            default => __('Delivery :price', ['price' => $price]),
        };
        $time = trim((string) $cheapest->estimated_days);

        // Between marks that keep "3-5 days" in its own order in a text from right to left.
        if ($time !== '' && StoreLanguage::direction() === 'rtl') {
            $time = "\u{2068}{$time}\u{2069}";
        }

        // The store writes the time itself: "3-5 days", but also "Same day".
        return match (true) {
            $time === '' => $delivery,
            (bool) preg_match('/^\x{2068}?\d/u', $time) => __(':delivery in :time', ['delivery' => $delivery, 'time' => $time]),
            default => "{$delivery} ({$time})",
        };
    }

    /** "7-day returns", when the store says how many days. */
    public static function returns(): ?string
    {
        $days = app('tenant')->return_days;

        return $days ? __(':count-day returns', ['count' => $days]) : null;
    }

    /** What the store wrote about shipping and returns, for the tab that all its products have. */
    public static function details(): ?string
    {
        $html = RichText::sanitize(app('tenant')->shipping_info);

        return RichText::isBlank($html) ? null : $html;
    }

    /** The page with the store's rules for returns. */
    public static function returnsUrl(): ?string
    {
        return Page::published()->where('slug', 'returns')->exists() ? route('storefront.page', 'returns') : null;
    }
}
