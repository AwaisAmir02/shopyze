<?php

namespace App\Services\Checkout;

use App\Models\Coupon;
use App\Models\GiftCard;
use App\Models\Market;
use App\Models\ShippingMethod;
use App\Models\TaxSetting;

/**
 * What a bag costs: the one calculation behind the total shown at checkout
 * and the order itself. Tax is on the goods after the coupon, not on
 * delivery. Without a delivery method or a country the parts that depend on
 * it are null. A gift card pays for part of the total or all of it.
 */
final class CartTotals
{
    private function __construct(
        public readonly float $subtotal,
        public readonly float $discount,
        public readonly ?float $shipping,
        public readonly ?float $tax,
        public readonly ?float $total,
        public readonly ?float $gift_card,
        public readonly ?float $due,
    ) {
    }

    /**
     * @param Coupon|null $coupon one that this bag can have (Coupon::problemWith())
     * @param GiftCard|null $card one that can pay (GiftCard::problem())
     * @param Market|null $market the one it is sent to: $method is one of its, and everything is in its currency
     * @param float $discount an amount off that the store gives itself, on top of a coupon
     */
    public static function of(array $cart, ?ShippingMethod $method, ?string $country, ?Coupon $coupon = null, ?GiftCard $card = null, float $discount = 0, ?Market $market = null): self
    {
        $cart = $market?->cart($cart) ?? $cart;
        // Its credit is in the store's currency.
        $card = $market?->isForeign() ? null : $card;
        $subtotal = round(array_sum(array_map(fn ($item) => $item['price'] * $item['qty'], $cart)), 2);
        $discount = min($subtotal, round(($coupon?->discountOn($cart, $market?->rate() ?? 1) ?? 0.0) + $discount, 2));
        $goods = max(0, $subtotal - $discount);

        $shipping = $method ? ($coupon?->givesFreeShipping() ? 0.0 : (float) $method->cost) : null;
        $tax = $country === null ? null : round($goods * self::taxRate($country) / 100, 2);

        $total = $shipping === null || $tax === null ? null : round($goods + $shipping + $tax, 2);
        $credit = $card ? ($total === null ? null : min($total, (float) $card->remaining_balance)) : 0.0;

        return new self($subtotal, $discount, $shipping, $tax, $total, $credit, $total === null ? null : round($total - $credit, 2));
    }

    public static function taxRate(string $country): float
    {
        return (float) (TaxSetting::where('country_code', $country)->where('is_active', true)->first()?->rate_percentage ?? 0);
    }

    /** @return array{subtotal: float, discount: float, shipping: ?float, tax: ?float, total: ?float, gift_card: ?float, due: ?float} */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
