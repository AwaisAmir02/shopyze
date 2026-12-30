<?php

namespace App\Services\Inventory;

use App\Models\Location;
use App\Models\Product;
use App\Models\PurchaseOrder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** The goods of a store that are nearly gone where orders take them from, the scarcest first. */
final class LowStock
{
    /** This many or fewer is little. */
    public const LIMIT = 5;

    /** @return Collection<int, object{product: Product, variant: ?\App\Models\ProductVariant, label: string, qty: int, coming: int}> */
    public static function of(int $tenantId, int $limit): Collection
    {
        // Every variant by itself; a product with variants has no stock of its own. A hidden product counts when a bundle needs it.
        $rows = DB::table('products as p')->leftJoin('product_variants as v', 'v.product_id', '=', 'p.id')
            ->leftJoin('stock_levels as s', fn ($join) => $join->on('s.product_id', '=', 'p.id')->whereRaw('s.variant_id <=> v.id')->where('s.location_id', Location::defaultOf($tenantId)->id))
            ->where('p.tenant_id', $tenantId)->where('p.product_type', Product::PHYSICAL)
            ->where(fn ($q) => $q->where('p.status', 'active')->orWhereExists(fn ($q) => $q->from('bundle_items as b')->whereColumn('b.product_id', 'p.id')))
            ->whereRaw('coalesce(s.qty, 0) <= ?', [self::LIMIT])
            ->orderByRaw('coalesce(s.qty, 0), p.name, v.id')->limit($limit)
            ->selectRaw('p.id as product_id, v.id as variant_id, coalesce(s.qty, 0) as qty')->get();
        $products = Product::with('variants')->findMany($rows->pluck('product_id'))->keyBy('id');
        $coming = DB::table('purchase_order_items as i')->join('purchase_orders as o', 'o.id', '=', 'i.purchase_order_id')
            ->where('o.tenant_id', $tenantId)->where('o.status', PurchaseOrder::ORDERED)->whereIn('i.product_id', $products->keys())
            ->groupBy('i.product_id', 'i.variant_id')->selectRaw("concat(i.product_id, '_', ifnull(i.variant_id, '')) as good, sum(i.qty) as qty")->pluck('qty', 'good');

        return $rows->map(function ($row) use ($products, $coming) {
            $product = $products[$row->product_id];
            $variant = $row->variant_id ? $product->variants->firstWhere('id', $row->variant_id) : null;

            return (object) ['product' => $product, 'variant' => $variant, 'label' => Stock::label($product, $variant), 'qty' => (int) $row->qty, 'coming' => (int) ($coming["{$row->product_id}_{$row->variant_id}"] ?? 0)];
        });
    }
}
