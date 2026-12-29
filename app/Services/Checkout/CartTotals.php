<?php

namespace App\Services\Checkout;

use App\Models\Coupon;
use App\Models\ShippingMethod;
use App\Models\TaxSetting;

/**
 * What a bag costs: the one calculation behind the total shown at checkout
 * and the order itself. Tax is on the goods after the coupon, not on
 * delivery. Without a delivery method or a country the parts that depend on
 * it are null.
 */
final class CartTotals
{
    private function __construct(
        public readonly float $subtotal,
        public readonly float $discount,
        public readonly ?float $shipping,
        public readonly ?float $tax,
        public readonly ?float $total,
    ) {
    }

    /** @param Coupon|null $coupon one that this bag can have (Coupon::problemWith()) */
    public static function of(array $cart, ?ShippingMethod $method, ?string $country, ?Coupon $coupon = null): self
    {
        $subtotal = round(array_sum(array_map(fn ($item) => $item['price'] * $item['qty'], $cart)), 2);
        $discount = $coupon?->discountOn($cart) ?? 0.0;
        $goods = max(0, $subtotal - $discount);

        $shipping = $method ? ($coupon?->givesFreeShipping() ? 0.0 : (float) $method->cost) : null;
        $tax = $country === null ? null : round($goods * self::taxRate($country) / 100, 2);

        return new self($subtotal, $discount, $shipping, $tax,
            $shipping === null || $tax === null ? null : round($goods + $shipping + $tax, 2));
    }

    public static function taxRate(string $country): float
    {
        return (float) (TaxSetting::where('country_code', $country)->where('is_active', true)->first()?->rate_percentage ?? 0);
    }

    /** @return array{subtotal: float, discount: float, shipping: ?float, tax: ?float, total: ?float} */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
