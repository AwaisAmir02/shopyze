<?php

namespace App\Services\Inventory;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Validation\ValidationException;

/** Products with a number each, as client/partials/goods-list.blade.php sends them: what is in a bundle or a purchase order. */
final class GoodsList
{
    /** @param string $field the name of the list in the form */
    public static function rules(string $field, int $max): array
    {
        return [
            $field => "required|array|min:1|max:{$max}",
            "{$field}.*.product_id" => 'required|integer',
            "{$field}.*.variant_id" => 'nullable|integer',
            "{$field}.*.qty" => 'required|integer|min:1|max:100000',
        ];
    }

    /**
     * The products behind the lines, which are of this store, have a stock, and are there once.
     *
     * @return list<array{product: Product, variant: ?ProductVariant, qty: int, line: array}>
     * @throws ValidationException
     */
    public static function read(array $lines, string $field, ?Product $except = null): array
    {
        $refuse = fn (string $message) => throw ValidationException::withMessages([$field => $message]);
        $products = Product::with('variants')->whereIn('id', array_column($lines, 'product_id'))->get()->keyBy('id');
        $goods = [];
        foreach ($lines as $line) {
            $product = $products->get((int) $line['product_id']);
            $variant = $product && ! empty($line['variant_id']) ? $product->variants->firstWhere('id', (int) $line['variant_id']) : null;
            if (! $product || (! empty($line['variant_id']) && ! $variant)) {
                $refuse('One of the products no longer exists. Remove it and try again.');
            }
            if (! $product->isPhysical() || $product->is($except)) {
                $refuse("{$product->name} has no stock of its own, so it can't be in this list.");
            }
            if (! $variant && $product->variants->isNotEmpty()) {
                $refuse("Choose which variant of {$product->name}: remove it and find it again.");
            }
            $key = $product->id . '_' . $variant?->id;
            if (isset($goods[$key])) {
                $refuse("{$product->name} is in the list twice. Put it in one line.");
            }
            $goods[$key] = ['product' => $product, 'variant' => $variant, 'qty' => (int) $line['qty'], 'line' => $line];
        }

        return array_values($goods);
    }

    /** What was typed, for when the form comes back with a mistake. */
    public static function typed(mixed $lines): array
    {
        $lines = array_filter(is_array($lines) ? $lines : [], fn ($line) => is_array($line) && is_numeric($line['product_id'] ?? null));
        $products = Product::with('variants')->whereIn('id', array_column($lines, 'product_id'))->get()->keyBy('id');

        return array_values(array_filter(array_map(function ($line) use ($products) {
            $product = $products->get((int) $line['product_id']);
            $variant = $product?->variants->firstWhere('id', (int) ($line['variant_id'] ?? 0));

            return $product ? ['product_id' => $product->id, 'variant_id' => $variant?->id, 'label' => Stock::label($product, $variant)]
                + array_map(fn ($value) => is_scalar($value) ? $value : null, array_intersect_key($line, ['qty' => 1, 'cost' => 1])) : null;
        }, $lines)));
    }
}
