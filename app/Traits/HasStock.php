<?php

namespace App\Traits;

use App\Models\Location;
use App\Models\ProductVariant;
use App\Models\StockLevel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * For products and their variants: "stock_qty" is no column but the number at
 * the store's default location, which is what is for sale. Setting it and
 * saving writes that number (App\Models\StockLevel).
 */
trait HasStock
{
    private ?int $newStock = null;

    public function initializeHasStock(): void
    {
        $this->with[] = 'stock';
    }

    public static function bootHasStock(): void
    {
        static::saved(function (self $model) {
            if ($model->newStock === null) {
                return;
            }
            $isVariant = $model instanceof ProductVariant;
            if (! $isVariant && $model->isBundle()) {
                $model->newStock = null;

                return;
            }
            $level = StockLevel::updateOrCreate([
                'location_id' => Location::defaultOf($isVariant ? $model->product->tenant_id : $model->tenant_id)->id,
                'product_id' => $isVariant ? $model->product_id : $model->id,
                'variant_id' => $isVariant ? $model->id : null,
            ], ['qty' => $model->newStock]);
            $model->newStock = null;
            $model->setRelation('stock', $level);
        });
    }

    public function stock(): HasOne
    {
        return $this->hasOne(StockLevel::class, $this->stockKey())->when($this->stockKey() === 'product_id', fn ($q) => $q->whereNull('variant_id'))->forSale();
    }

    /** At every location. */
    public function stockLevels(): HasMany
    {
        return $this->hasMany(StockLevel::class, $this->stockKey())->when($this->stockKey() === 'product_id', fn ($q) => $q->whereNull('variant_id'));
    }

    public function getStockQtyAttribute(): int
    {
        return $this->newStock ?? (int) $this->stock?->qty;
    }

    public function setStockQtyAttribute(int|string|null $qty): void
    {
        $this->newStock = (int) $qty;
    }

    private function stockKey(): string
    {
        return $this instanceof ProductVariant ? 'variant_id' : 'product_id';
    }
}
