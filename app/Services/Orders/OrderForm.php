<?php

namespace App\Services\Orders;

use App\Models\Product;
use App\Services\Checkout\Bag;
use Illuminate\Validation\ValidationException;

/** The product lines of the forms where the store makes an order itself (resources/js/order-form.js). */
final class OrderForm
{
    public const RULES = [
        'lines' => 'required|array|min:1|max:100',
        'lines.*.product_id' => 'required|integer',
        'lines.*.variant_id' => 'nullable|integer',
        'lines.*.qty' => 'required|integer|min:1|max:100000',
        'lines.*.price' => 'required|numeric|min:0|max:9999999',
        'discount' => 'nullable|numeric|min:0|max:9999999',
        'country_code' => 'required|string|size:2|alpha:ascii',
    ];

    public const MESSAGES = ['lines.required' => 'Add at least one product.'];

    /**
     * @param array $lines validated with RULES
     * @return array a bag with the prices the store typed
     * @throws ValidationException
     */
    public static function cart(array $lines): array
    {
        $products = Product::with('images', 'variants')->whereIn('id', array_column($lines, 'product_id'))->get()->keyBy('id');
        $cart = [];
        foreach ($lines as $line) {
            $product = $products->get((int) $line['product_id']);
            $variant = $product && ! empty($line['variant_id']) ? $product->variants->firstWhere('id', (int) $line['variant_id']) : null;
            if (! $product || (! empty($line['variant_id']) && ! $variant)) {
                throw ValidationException::withMessages(['lines' => 'One of the products no longer exists. Remove it and try again.']);
            }
            $key = Bag::key($product, $variant);
            if (isset($cart[$key])) {
                throw ValidationException::withMessages(['lines' => "{$product->name} is in the list twice. Put it in one line."]);
            }
            $cart[$key] = ['price' => round((float) $line['price'], 2)] + Bag::line($product, $variant, (int) $line['qty']);
        }

        return $cart;
    }

    /** @param list<array{label: string, available: int, wanted: int}> $short from OrderWriter::lockStock() */
    public static function refuseShort(array $short): void
    {
        if ($short) {
            throw ValidationException::withMessages(['lines' => array_map(
                fn ($line) => "Only {$line['available']} of {$line['label']} in stock, and this order has {$line['wanted']}.", $short
            )]);
        }
    }
}
