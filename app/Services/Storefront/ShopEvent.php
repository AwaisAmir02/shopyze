<?php

namespace App\Services\Storefront;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Currency;

/** Something a shopper just did, as told to the store's plugins (Plugin::shopEvent()). */
class ShopEvent
{
    public const ADDED_TO_CART = 'added_to_cart';
    public const ORDER_PLACED = 'order_placed';

    /**
     * @param float $value what the goods cost after a coupon, without delivery and tax
     * @param list<array{id: string, name: string, variant: ?string, price: float, qty: int}> $items
     * @param Order|null $order for ORDER_PLACED
     */
    private function __construct(
        public readonly string $name,
        public readonly string $currency,
        public readonly float $value,
        public readonly array $items,
        public readonly ?Order $order = null,
    ) {
    }

    /** @param float|string $price of one, with the variant's adjustment */
    public static function addedToCart(Product $product, ?ProductVariant $variant, int $qty, float|string $price): self
    {
        return new self(self::ADDED_TO_CART, Currency::current(), round($price * $qty, 2), [self::item($product, $variant, $qty, $price)]);
    }

    public static function orderPlaced(Order $order): self
    {
        $order->loadMissing('items.product', 'items.variant');

        return new self(
            self::ORDER_PLACED,
            $order->currency_code,
            round($order->subtotal - $order->coupon_discount, 2),
            $order->items->map(fn (OrderItem $item) => self::item($item->product, $item->variant, $item->qty, $item->price))->all(),
            $order,
        );
    }

    private static function item(Product $product, ?ProductVariant $variant, int $qty, float|string $price): array
    {
        return [
            'id' => (string) $product->id,
            'name' => $product->name,
            'variant' => $variant?->value,
            'price' => round((float) $price, 2),
            'qty' => $qty,
        ];
    }
}
