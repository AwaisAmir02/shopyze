<?php

namespace App\Models;

use App\Support\Search;
use App\Traits\BelongsToTenant;
use App\Traits\HasStock;
use App\Traits\HasTags;
use App\Traits\HasUniqueSlug;
use App\Services\Companies\CompanyPrices;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use BelongsToTenant, HasStock, HasTags, HasUniqueSlug;

    public const SLUG_PATTERN = Page::SLUG_PATTERN;

    public const PHYSICAL = 'physical';

    /** Booked for a time with a member of staff instead of sent; it has no stock and no variants. */
    public const SERVICE = 'service';

    public const TYPES = [self::PHYSICAL => 'Physical product', self::SERVICE => 'Service, by appointment'];

    protected $attributes = ['product_type' => self::PHYSICAL];

    /** Months between two orders of a product sold as a subscription (ProductSubscription). */
    public const REPEATS = [1 => 'Every month', 3 => 'Every 3 months'];

    protected $fillable = [
        'tenant_id',
        'category_id',
        'name',
        'slug',
        'product_type',
        'duration_minutes',
        'repeat_months',
        'repeat_is_flexible',
        'description',
        'price',
        'compare_at_price',
        'sku',
        'stock_qty',
        'status',
        'is_featured',
        'tags',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'compare_at_price' => 'decimal:2',
        'duration_minutes' => 'integer',
        'repeat_months' => 'integer',
        'repeat_is_flexible' => 'boolean',
        'is_featured' => 'boolean',
    ];

    /** The store's price, or that of the company the shopper buys for (CompanyPrices). */
    protected function price(): Attribute
    {
        return Attribute::get(fn ($price) => $price === null ? null : CompanyPrices::current()?->of($this->id) ?? $this->asDecimal($price, 2));
    }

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

    /** Who does this service. */
    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(ClientUser::class, 'product_staff')->orderBy('client_users.id');
    }

    public function isService(): bool
    {
        return $this->product_type === self::SERVICE;
    }

    public function testimonials(): HasMany
    {
        return $this->hasMany(Testimonial::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** By name, SKU or tag. */
    public function scopeSearch($query, string $text): void
    {
        $query->whereAny(['name', 'sku', 'tags'], 'like', Search::contains($text));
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

    /** The description as one line of plain text; may be empty. */
    public function plainDescription(): string
    {
        return trim(preg_replace('/\s+/u', ' ', strip_tags((string) $this->description)));
    }

    /** <title> text of the product's page. */
    public function seoTitle(): string
    {
        return $this->name;
    }

    /** <meta name="description"> of the product's page. */
    public function seoDescription(): string
    {
        return $this->plainDescription() ?: ($this->isService() ? 'Book' : 'Buy') . " {$this->name} at " . app('tenant')->name . '.';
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
