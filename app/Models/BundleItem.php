<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One of the products in a bundle, and how many of it. */
class BundleItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['bundle_id', 'product_id', 'variant_id', 'qty'];

    protected $casts = ['qty' => 'integer'];

    public function bundle(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'bundle_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function label(): string
    {
        return ($this->product?->name ?? 'Deleted product') . ($this->variant ? " ({$this->variant->name}: {$this->variant->value})" : '');
    }

    /** False when the product or the variant that was chosen is gone, or it has variants since. */
    public function isThere(): bool
    {
        return $this->product && $this->product->isPhysical() && ($this->variant || $this->product->variants->isEmpty());
    }

    /** For how many bundles there is enough of it. */
    public function enoughFor(): int
    {
        return $this->isThere() ? intdiv(max(0, ($this->variant ?? $this->product)->stock_qty), max(1, $this->qty)) : 0;
    }
}
