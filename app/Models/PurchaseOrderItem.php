<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['purchase_order_id', 'product_id', 'variant_id', 'name', 'qty', 'cost'];

    protected $casts = ['qty' => 'integer', 'cost' => 'decimal:2'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    /** False when the product or the variant is gone, or can't have a stock any more. */
    public function isThere(): bool
    {
        return $this->product && $this->product->isPhysical() && ($this->variant || $this->product->variants->isEmpty());
    }
}
