<?php

namespace App\Services\Checkout;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Companies\CompanyPrices;

/** The lines of a shopping bag, as they are kept in the session. */
final class Bag
{
    /** Products without a picture show this one. */
    private const NO_IMAGE = 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=600&auto=format&fit=crop&q=60';

    public static function key(Product $product, ?ProductVariant $variant): string
    {
        return $product->id . '_' . ($variant ? $variant->id : 'none');
    }

    /** One line, at today's price. */
    public static function line(Product $product, ?ProductVariant $variant, int $qty): array
    {
        $price = CompanyPrices::current()?->of($product->id, $qty) ?? $product->price;

        return [
            'product_id' => $product->id,
            'variant_id' => $variant?->id,
            'name' => $product->name,
            'variant_name' => $variant ? $variant->name . ': ' . $variant->value : null,
            'price' => $variant ? $price + $variant->price_adjustment : $price,
            'qty' => $qty,
            'image' => $product->images->first()?->path ?? self::NO_IMAGE,
        ];
    }

    /** The same bag at the prices that count now, for another shopper than it was filled by, or for other quantities. */
    public static function repriced(array $cart): array
    {
        $products = Product::with('variants')->whereIn('id', array_column($cart, 'product_id'))->get()->keyBy('id');

        return array_map(function ($line) use ($products) {
            $product = $products->get($line['product_id']);
            $variant = $product && $line['variant_id'] ? $product->variants->firstWhere('id', $line['variant_id']) : null;

            return $product ? ['price' => self::line($product, $variant, (int) $line['qty'])['price']] + $line : $line;
        }, $cart);
    }

    /** How many can go into a bag. Services are booked instead. */
    public static function stock(Product $product, ?ProductVariant $variant): int
    {
        if ($product->isService()) {
            return 0;
        }

        return (int) ($variant ? $variant->stock_qty : $product->stock_qty);
    }

    /** What the goods cost, without delivery and tax. */
    public static function value(array $cart): float
    {
        return round(array_sum(array_map(fn ($line) => $line['price'] * $line['qty'], $cart)), 2);
    }

    /**
     * An earlier bag as it can be bought now: today's prices, without what is
     * gone, and no more than is in stock.
     */
    public static function refreshed(array $cart): array
    {
        $products = Product::with('images', 'variants')->where('status', 'active')->whereIn('id', array_column($cart, 'product_id'))->get()->keyBy('id');
        $bag = [];
        foreach ($cart as $line) {
            $product = $products->get($line['product_id']);
            $variant = $product && $line['variant_id'] ? $product->variants->firstWhere('id', $line['variant_id']) : null;
            if (! $product || (bool) $line['variant_id'] !== ($variant !== null)) {
                continue;
            }
            if (($qty = min((int) $line['qty'], self::stock($product, $variant))) > 0) {
                $bag[self::key($product, $variant)] = self::line($product, $variant, $qty);
            }
        }

        return $bag;
    }
}
