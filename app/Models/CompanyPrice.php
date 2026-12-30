<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What one company pays for a product from a quantity on, in place of
 * Product::$price. Variants still add their own difference.
 */
class CompanyPrice extends Model
{
    protected $fillable = ['company_id', 'product_id', 'min_qty', 'price'];

    protected $casts = ['price' => 'decimal:2', 'min_qty' => 'integer'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
