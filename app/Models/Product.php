<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'category_id',
        'name',
        'slug',
        'description',
        'price',
        'compare_at_price',
        'sku',
        'stock_qty',
        'status',
        'is_featured',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'compare_at_price' => 'decimal:2',
        'stock_qty' => 'integer',
        'is_featured' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order', 'asc');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function testimonials(): HasMany
    {
        return $this->hasMany(Testimonial::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function averageRating(): ?float
    {
        $avg = $this->testimonials()->whereNotNull('rating')->avg('rating');

        return $avg !== null ? round((float) $avg, 1) : null;
    }

    public function reviewCount(): int
    {
        return $this->testimonials()->whereNotNull('rating')->count();
    }

    public function isNew(): bool
    {
        return $this->created_at && $this->created_at->gt(now()->subDays(7));
    }

    /**
     * How many a shopper can buy. A product with variants is sold only as one
     * of them, so its stock is theirs and its own stock_qty doesn't count.
     */
    public function availableStock(): int
    {
        return (int) ($this->variants->isNotEmpty() ? $this->variants->sum('stock_qty') : $this->stock_qty);
    }

    /** The most one bag line can hold: a line is a single variant. */
    public function maxPerLine(): int
    {
        return (int) ($this->variants->isNotEmpty() ? $this->variants->max('stock_qty') : $this->stock_qty);
    }

    public function hasDiscount(): bool
    {
        return $this->compare_at_price !== null && $this->compare_at_price > $this->price;
    }

    public function discountPercent(): int
    {
        if (!$this->hasDiscount()) {
            return 0;
        }

        return (int) round((($this->compare_at_price - $this->price) / $this->compare_at_price) * 100);
    }
}
