<?php

namespace App\Models;

use App\Traits\HasStock;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    use HasStock;

    public const TYPE_TEXT = 'text';
    public const TYPE_COLOR = 'color';
    public const TYPES = [self::TYPE_TEXT, self::TYPE_COLOR];

    protected $fillable = [
        'product_id',
        'name',
        'value',
        'sku',
        'option_type',
        'price_adjustment',
        'stock_qty',
    ];

    protected $casts = [
        'price_adjustment' => 'decimal:2',
    ];

    /** A color option: its value is a #rrggbb hex, shown as a swatch. */
    public function isColor(): bool
    {
        return $this->option_type === self::TYPE_COLOR;
    }

    /** Optional images shown in the gallery when this variant is chosen. */
    public function images(): HasMany
    {
        return $this->hasMany(ProductVariantImage::class)->orderBy('sort_order');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
