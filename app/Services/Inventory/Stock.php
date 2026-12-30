<?php

namespace App\Services\Inventory;

use App\Models\ActivityLog;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockLevel;
use App\Models\StockTransfer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Changes to how many goods are where. */
final class Stock
{
    /** The row of one item at one location, held until the transaction ends. */
    public static function hold(int $locationId, int $productId, ?int $variantId): StockLevel
    {
        $key = ['location_id' => $locationId, 'product_id' => $productId, 'variant_id' => $variantId];

        return StockLevel::where($key)->lockForUpdate()->first()
            ?? StockLevel::whereKey(StockLevel::firstOrCreate($key, ['qty' => 0])->id)->lockForUpdate()->first();
    }

    /** Adds to what is there now (or takes from it), so that a sale in the meantime isn't undone. */
    public static function adjust(Location $location, Product $product, ?ProductVariant $variant, int $by): void
    {
        DB::transaction(function () use ($location, $product, $variant, $by) {
            $level = self::hold($location->id, $product->id, $variant?->id);
            $level->update(['qty' => max(0, $level->qty + $by)]);
        });
        ActivityLog::log('stock.changed', self::label($product, $variant) . " at {$location->name}: " . ($by > 0 ? '+' : '') . $by, $product);
    }

    /** @throws ValidationException when there aren't that many */
    public static function transfer(Product $product, ?ProductVariant $variant, Location $from, Location $to, int $qty, string $by, ?string $note): StockTransfer
    {
        return DB::transaction(function () use ($product, $variant, $from, $to, $qty, $by, $note) {
            // Always in the same order, so that two transfers in opposite directions don't wait for each other.
            $levels = [];
            foreach (collect([$from->id, $to->id])->sort() as $id) {
                $levels[$id] = self::hold($id, $product->id, $variant?->id);
            }
            if ($levels[$from->id]->qty < $qty) {
                throw ValidationException::withMessages(['qty' => "There are only {$levels[$from->id]->qty} at {$from->name}."]);
            }
            $levels[$from->id]->decrement('qty', $qty);
            $levels[$to->id]->increment('qty', $qty);
            $label = self::label($product, $variant);
            ActivityLog::log('stock.transferred', "Moved {$qty} × {$label} from {$from->name} to {$to->name}", $product);

            return StockTransfer::create(['product_id' => $product->id, 'item' => $label, 'from_name' => $from->name, 'to_name' => $to->name, 'qty' => $qty, 'by_name' => $by, 'note' => $note]);
        });
    }

    private static function label(Product $product, ?ProductVariant $variant): string
    {
        return $product->name . ($variant ? " ({$variant->name}: {$variant->value})" : '');
    }
}
